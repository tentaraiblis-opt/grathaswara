<?php

namespace App\Modules\Identity\Support;

class PermissionRegistry
{
    /**
     * name => [label, group]
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const ALL = [
        'books.view' => ['Lihat buku', 'Buku'],
        'books.create' => ['Buat buku', 'Buku'],
        'books.update' => ['Ubah buku', 'Buku'],
        'books.delete' => ['Hapus buku', 'Buku'],
        'books.publish' => ['Terbitkan / jadwalkan buku', 'Buku'],
        'books.archive' => ['Arsipkan buku', 'Buku'],
        'authors.manage' => ['Kelola penulis', 'Katalog'],
        'genres.manage' => ['Kelola genre', 'Katalog'],
        'chapters.view' => ['Lihat bab', 'Bab'],
        'chapters.manage' => ['Kelola bab', 'Bab'],
        'chapters.publish' => ['Terbitkan bab', 'Bab'],
        'audio.upload' => ['Unggah audio bab', 'Audio'],
        'audio.manage' => ['Kelola audio bab', 'Audio'],
        'users.manage' => ['Kelola pengguna', 'Pengguna'],
        'roles.manage' => ['Kelola role dan permission', 'Pengguna'],
        'reports.view' => ['Lihat laporan penggunaan', 'Laporan'],
        'settings.manage' => ['Kelola pengaturan', 'Sistem'],
        'audit.view' => ['Lihat audit log', 'Sistem'],
        'comments.moderate' => ['Moderasi komentar', 'Moderasi'],
        'reviews.moderate' => ['Moderasi ulasan', 'Moderasi'],
    ];

    /**
     * Role => permissions. Super Admin gets everything.
     *
     * @var array<string, array<int, string>>
     */
    public const ROLES = [
        'super_admin' => ['*'],
        'content_admin' => [
            'books.view', 'books.create', 'books.update', 'books.delete', 'books.publish', 'books.archive',
            'authors.manage', 'genres.manage', 'chapters.view', 'chapters.manage', 'chapters.publish',
            'audio.upload', 'audio.manage', 'reports.view', 'comments.moderate', 'reviews.moderate',
        ],
        'editor' => [
            'books.view', 'books.create', 'books.update', 'authors.manage', 'genres.manage',
            'chapters.view', 'chapters.manage', 'audio.upload',
        ],
        'moderator' => ['books.view', 'chapters.view', 'comments.moderate', 'reviews.moderate'],
        'analyst' => ['books.view', 'chapters.view', 'reports.view'],
    ];
}
