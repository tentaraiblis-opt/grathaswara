export interface Genre {
    id: number;
    name: string;
    slug: string;
    books_count?: number;
}

export interface Author {
    id: number;
    name: string;
    slug: string;
    bio?: string | null;
    avatar_url?: string | null;
}

export interface ChapterAudio {
    id: number;
    duration_seconds: number | null;
    source_type: string;
    status: string;
}

export interface Chapter {
    id: number;
    book_id?: number;
    chapter_number: number;
    title: string;
    word_count?: number;
    is_free: boolean;
    status?: string;
    published_at?: string | null;
    audio: ChapterAudio | null;
    is_completed?: boolean;
    content_html?: string | null;
    navigation?: {
        previous: { id: number; chapter_number: number; title: string } | null;
        next: { id: number; chapter_number: number; title: string } | null;
    };
    book?: { id: number; title: string; slug: string; cover_url?: string | null };
    progress?: { read_position: number | null; read_position_parts: { paragraph: number; offset: number } | null };
}

export interface Book {
    id: number;
    title: string;
    slug: string;
    cover_url: string | null;
    author?: Author;
    genres?: Genre[];
    status?: string;
    is_completed: boolean;
    age_rating?: number;
    chapters_count?: number;
    formats: { text: boolean; audio: boolean };
    audio_duration_seconds?: number;
    published_at?: string | null;
    updated_at?: string | null;
    synopsis?: string | null;
    synopsis_excerpt?: string;
    chapters?: Chapter[];
    similar?: Book[];
    library?: { library_status: string; is_favorite: boolean } | null;
    progress?: Array<{ mode: string; chapter_id: number; position_value: number; progress_percent: number; chapter?: { id: number; title: string; chapter_number: number } }>;
}

export interface PaginationMeta {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
}

export interface ApiEnvelope<T> {
    data: T;
    meta: Record<string, unknown> | null;
    message: string | null;
    code?: string;
    errors?: Record<string, string[]>;
}

export interface User {
    id: number;
    name: string;
    email: string;
    status: string;
    email_verified_at: string | null;
    preferences: ReaderPreferences;
    roles?: string[];
}

export interface ReaderPreferences {
    font_size: number;
    line_height: number;
    font_family: 'inter' | 'literata' | 'lora' | 'system';
    theme: 'light' | 'sepia' | 'dark';
    text_width: 'narrow' | 'medium' | 'wide';
    playback_speed: number;
    sleep_timer_minutes: number;
    locale: string;
}

export interface AudioAccess {
    url: string;
    expires_at: string;
    expires_in_seconds: number;
    mime_type: string | null;
    duration_seconds: number | null;
    source_type: string;
    chapter: {
        id: number;
        title: string;
        chapter_number: number;
        book_title: string;
        cover_url: string | null;
    };
}
