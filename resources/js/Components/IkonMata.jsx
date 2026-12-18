// Ikon mata untuk tombol lihat/sembunyikan kata sandi di halaman autentikasi.
export default function IkonMata({ tertutup }) {
    return tertutup ? (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
            <path d="M4 4l16 16" strokeLinecap="round" />
            <path d="M9.9 5.2A9.9 9.9 0 0 1 12 5c5 0 8.6 4.2 9.6 6.3.2.4.2 1 0 1.4-.4.9-1.4 2.3-2.9 3.6" strokeLinecap="round" />
            <path d="M6.4 7.4C4.6 8.8 3.2 10.5 2.4 11.3c-.2.4-.2 1 0 1.4C3.4 14.8 7 19 12 19c1.4 0 2.7-.3 3.8-.8" strokeLinecap="round" />
            <path d="M10.3 10.3a2.4 2.4 0 0 0 3.4 3.4" strokeLinecap="round" />
        </svg>
    ) : (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
            <path d="M2.4 11.3C3.4 9.2 7 5 12 5s8.6 4.2 9.6 6.3c.2.4.2 1 0 1.4C20.6 14.8 17 19 12 19s-8.6-4.2-9.6-6.3c-.2-.4-.2-1 0-1.4Z" strokeLinejoin="round" />
            <circle cx="12" cy="12" r="2.6" />
        </svg>
    );
}
