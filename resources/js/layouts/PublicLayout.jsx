import { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { List, Ticket, X } from '@phosphor-icons/react';
import { FlashToast } from '../components/ui/FlashToast';

export function PublicLayout({ children }) {
    const { props, url } = usePage();
    const user = props?.auth?.user;
    const [menuOpen, setMenuOpen] = useState(false);

    const navLinks = [
        { label: 'Daftar Acara', href: '/' },
        { label: 'Cek Status Pendaftaran', href: '/registration-status' },
    ];

    return (
        <div className="min-h-screen flex flex-col bg-[#F8F7F4] text-[#141413]">
            <header className="no-print sticky top-0 z-40 border-b border-[#E6E3DC] bg-[#F8F7F4]/95 backdrop-blur-sm">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
                    <Link href="/" className="flex items-center gap-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F5132] rounded-md">
                        <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-[#0F5132] text-white">
                            <Ticket size={20} weight="duotone" />
                        </span>
                        <div className="leading-tight">
                            <span className="block text-sm font-bold tracking-tight text-[#141413]">
                                TicketInvite
                            </span>
                            <span className="block text-[11px] text-[#5C5A55]">
                                Sistem Undangan & Presensi QR
                            </span>
                        </div>
                    </Link>

                    <nav className="hidden md:flex items-center gap-1" aria-label="Navigasi utama">
                        {navLinks.map((item) => {
                            const active = url === item.href;
                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    className={`rounded-lg px-3.5 py-2 text-sm font-medium transition-colors ${
                                        active
                                            ? 'bg-[#EAF5EF] text-[#0F5132]'
                                            : 'text-[#5C5A55] hover:bg-[#F1EFEA] hover:text-[#141413]'
                                    }`}
                                >
                                    {item.label}
                                </Link>
                            );
                        })}
                        <div className="ml-3 pl-3 border-l border-[#E6E3DC]">
                            {user ? (
                                <Link
                                    href="/admin/dashboard"
                                    className="inline-flex min-h-[40px] items-center rounded-lg bg-[#0F5132] px-4 py-2 text-sm font-medium text-white hover:bg-[#0B3D26] transition-colors"
                                >
                                    Panel Admin
                                </Link>
                            ) : (
                                <Link
                                    href="/login"
                                    className="inline-flex min-h-[40px] items-center rounded-lg border border-[#D8D4CA] bg-white px-4 py-2 text-sm font-medium text-[#141413] hover:bg-[#F1EFEA] transition-colors"
                                >
                                    Masuk Panitia
                                </Link>
                            )}
                        </div>
                    </nav>

                    <button
                        type="button"
                        onClick={() => setMenuOpen((v) => !v)}
                        aria-label="Buka menu navigasi"
                        aria-expanded={menuOpen}
                        className="flex h-11 w-11 items-center justify-center rounded-lg border border-[#E6E3DC] bg-white text-[#141413] md:hidden"
                    >
                        {menuOpen ? <X size={20} weight="bold" /> : <List size={20} weight="bold" />}
                    </button>
                </div>

                {menuOpen && (
                    <div className="border-t border-[#E6E3DC] bg-white px-4 py-4 md:hidden space-y-2">
                        {navLinks.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                onClick={() => setMenuOpen(false)}
                                className="block rounded-lg px-3.5 py-2.5 text-sm font-medium text-[#141413] hover:bg-[#F1EFEA]"
                            >
                                {item.label}
                            </Link>
                        ))}
                        <Link
                            href={user ? '/admin/dashboard' : '/login'}
                            onClick={() => setMenuOpen(false)}
                            className="block rounded-lg bg-[#0F5132] px-3.5 py-2.5 text-center text-sm font-medium text-white"
                        >
                            {user ? 'Panel Admin' : 'Masuk Panitia'}
                        </Link>
                    </div>
                )}
            </header>

            <main className="flex-1">{children}</main>

            <footer className="no-print border-t border-[#E6E3DC] bg-white mt-16">
                <div className="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <div className="flex items-center gap-2.5">
                        <span className="flex h-7 w-7 items-center justify-center rounded-md bg-[#0F5132] text-white">
                            <Ticket size={15} weight="duotone" />
                        </span>
                        <span className="text-sm font-semibold text-[#141413]">TicketInvite</span>
                        <span className="text-xs text-[#5C5A55]">Portal Undangan Digital & Presensi QR</span>
                    </div>
                    <div className="flex flex-wrap items-center gap-5 text-sm text-[#5C5A55]">
                        <Link href="/" className="hover:text-[#0F5132]">
                            Daftar Acara
                        </Link>
                        <Link href="/registration-status" className="hover:text-[#0F5132]">
                            Cek Pendaftaran
                        </Link>
                        <Link href="/login" className="hover:text-[#0F5132]">
                            Masuk Panitia
                        </Link>
                    </div>
                </div>
            </footer>

            <FlashToast />
        </div>
    );
}
