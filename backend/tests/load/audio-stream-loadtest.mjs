#!/usr/bin/env node
/**
 * Load test for GET /api/v1/audio/{id}/stream.
 *
 * No dependencies. It signs its own URLs with the same HMAC as AudioStorage:
 *   hash_hmac('sha256', "audio-stream:{id}:{expires}", APP_KEY)
 *
 * Usage (from backend/):
 *   node tests/load/audio-stream-loadtest.mjs --audio=1 --concurrency=8 --duration=15
 *
 * Flags:
 *   --base       API origin (default http://127.0.0.1:8000)
 *   --audio      comma separated ChapterAudio ids (default 1)
 *   --concurrency  parallel full downloads (default 8)
 *   --duration   seconds for the sequential and parallel phases (default 10)
 *   --range      bytes spec for the range phase (default 0-65535)
 *   --key        APP_KEY override (default: read backend/.env)
 */

import crypto from 'node:crypto'
import fs from 'node:fs'
import http from 'node:http'
import path from 'node:path'
import process from 'node:process'

const args = Object.fromEntries(
  process.argv.slice(2).map((a) => {
    const [k, ...v] = a.replace(/^--/, '').split('=')
    return [k, v.join('=') || 'true']
  }),
)

const base = new URL(args.base || 'http://127.0.0.1:8000')
const audioIds = String(args.audio || '1').split(',').map(Number)
const concurrency = Number(args.concurrency || 8)
const durationSec = Number(args.duration || 10)
const rangeSpec = args.range || '0-65535'

function readKey() {
  if (args.key) return args.key
  const envPath = path.resolve(process.cwd(), '.env')
  const line = fs.readFileSync(envPath, 'utf8').split('\n').find((l) => l.startsWith('APP_KEY='))
  if (!line) throw new Error('APP_KEY not found in .env; pass --key=')
  return line.slice('APP_KEY='.length).trim().replace(/^"|"$/g, '')
}

const appKey = readKey()
const expires = Math.floor(Date.now() / 1000) + 3600

function urlFor(audioId) {
  const signature = crypto.createHmac('sha256', appKey).update(`audio-stream:${audioId}:${expires}`).digest('hex')
  return `${base.origin}/api/v1/audio/${audioId}/stream?expires=${expires}&signature=${signature}`
}

const agent = new http.Agent({ keepAlive: true, maxSockets: concurrency + 4 })

function request(url, headers = {}) {
  return new Promise((resolve, reject) => {
    const started = process.hrtime.bigint()
    const req = http.request(url, { agent, headers }, (res) => {
      let bytes = 0
      let status = res.statusCode
      let cacheControl = res.headers['cache-control'] || ''
      let etag = res.headers.etag || ''
      res.on('data', (chunk) => {
        bytes += chunk.length
      })
      res.on('end', () => {
        resolve({
          status,
          bytes,
          cacheControl,
          etag,
          ms: Number(process.hrtime.bigint() - started) / 1e6,
        })
      })
      res.on('error', reject)
    })
    req.on('error', reject)
    req.end()
  })
}

const results = {
  config: {
    base: base.origin,
    audio: audioIds,
    concurrency,
    durationSec,
    range: rangeSpec,
    node: process.version,
    cpus: (await import('node:os')).cpus().length,
  },
}

function stats(samples) {
  const sorted = [...samples].sort((a, b) => a - b)
  const pick = (p) => Number((sorted[Math.min(sorted.length - 1, Math.floor(sorted.length * p))] ?? 0).toFixed(2))
  return {
    count: sorted.length,
    mean: Number((sorted.reduce((a, b) => a + b, 0) / sorted.length).toFixed(2)),
    p50: pick(0.5),
    p95: pick(0.95),
    max: pick(0.999),
  }
}

// ---- Phase 0: smoke -------------------------------------------------------
const smoke = await request(urlFor(audioIds[0]))
results.smoke = smoke
if (smoke.status !== 200) {
  console.error('Smoke request failed:', smoke)
  process.exit(1)
}
if (smoke.status === 429) console.error('Rate limited: raise AUDIO_RATE_LIMIT on the server for this test.')

// ---- Phase 1: revalidation (304) ----------------------------------------
const revalidated = await request(urlFor(audioIds[0]), { 'If-None-Match': smoke.etag })
results.revalidation = {
  status: revalidated.status,
  bytes: revalidated.bytes,
  ms: Number(revalidated.ms.toFixed(2)),
  cacheControl: revalidated.cacheControl,
}

// ---- Phase 2: sequential range requests ---------------------------------
const seq = []
const seqEnd = Date.now() + durationSec * 1000
let seqIndex = 0
let rateLimited = 0

while (Date.now() < seqEnd) {
  const id = audioIds[seqIndex++ % audioIds.length]
  const r = await request(urlFor(id), { Range: `bytes=${rangeSpec}` })
  if (r.status === 429) rateLimited++
  seq.push(r)
}

const seqMs = seq.reduce((a, r) => a + r.ms, 0)
results.sequentialRange = {
  requests: seq.length,
  requestsPerSecond: Number((seq.length / (seqMs / 1000)).toFixed(1)),
  latencyMs: stats(seq.map((r) => r.ms)),
  bytesPerSecond: Math.round(seq.reduce((a, r) => a + r.bytes, 0) / (seqMs / 1000)),
  statuses: countStatuses(seq),
}

// ---- Phase 3: parallel full downloads ----------------------------------
const full = []
const fullEnd = Date.now() + durationSec * 1000
let streamIndex = 0

async function downloader() {
  while (Date.now() < fullEnd) {
    const id = audioIds[streamIndex++ % audioIds.length]
    full.push(await request(urlFor(id)))
  }
}

const wallStart = Date.now()
await Promise.all(Array.from({ length: concurrency }, downloader))
const wall = (Date.now() - wallStart) / 1000

const totalBytes = full.reduce((a, r) => a + r.bytes, 0)
const avgFile = totalBytes / full.length
results.parallelFull = {
  streams: full.length,
  concurrency,
  wallSeconds: Number(wall.toFixed(2)),
  streamsPerSecond: Number((full.length / wall).toFixed(2)),
  streamLatencyMs: stats(full.map((r) => r.ms)),
  aggregateMBps: Number(((totalBytes / wall) / 1e6).toFixed(1)),
  averageFileBytes: Math.round(avgFile),
  statuses: countStatuses(full),
}

function countStatuses(list) {
  const out = {}
  for (const r of list) out[r.status] = (out[r.status] || 0) + 1
  return out
}

results.notes = {
  rateLimitedRequests: rateLimited,
  audioRateLimit: 'see config/media.php audio_rate_limit (default 120/min per user/IP)',
}

console.log(JSON.stringify(results, null, 2))
agent.destroy()
