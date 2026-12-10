import { useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import {
    ArrowSquareOut,
    CalendarCheck,
    ChartBar,
    ClipboardText,
    ClockCounterClockwise,
    EnvelopeSimple,
    List,
    QrCode,
    SignOut,
    SquaresFour,
    Ticket,
    UsersThree,
    X,
} from '@phosphor-icons/react';
import { FlashToast } from '../components/ui/FlashToast';

const ROLE_LABELS = {
    super_admin: 'Super Admin',
    admin: 'Admin Acara',
    operator: 'Operator Scan',
};

export function AdminLayout({ title, subtitle, actions, children }) {
    const { props, url } = usePage();
    const user = props?.auth?.user;
    const role = user?.role || 'operator';
    const [sidebarOpen, setSidebarOpen] = useState(false);

    const navGroups = [
        {
            heading: 'Operasional',
            items: [
                { label: 'Ringkasan', href: '/admin/dashboard', icon: SquaresFour, roles: ['super_admin', 'admin', 'operator'] },
                { label: 'Scanner QR', href: '/admin/scanner', icon: QrCode, roles: ['super_admin', 'admin', 'operator'] },
                { label: 'Laporan Hadir', href: '/admin/reports', icon: ChartBar, roles: ['super_admin', 'admin', 'operator'] },
            ],
        },
        {
            heading: 'Manajemen Acara',
            items: [
                { label: 'Daftar Acara', href: '/admin/events', icon: CalendarCheck, roles: ['super_admin', 'admin'] },
                { label: 'Undangan Tamu', href: '/admin/invitations', icon: EnvelopeSimple, roles: ['super_admin', 'admin'] },
                { label: 'Pendaftaran Online', href: '/admin/registrations', icon: ClipboardText, roles: ['super_admin', 'admin'] },
            ],
        },
        {
            heading: 'Sistem & Audit',
            items: [
                { label: 'Kelola Admin', href: '/admin/users', icon: UsersThree, roles: ['super_admin'] },
                { label: 'Log Aktivitas', href: '/admin/activity-logs', icon: ClockCounterClockwise, roles: ['super_admin', 'admin'] },
            ],
        },
    ];

    const handleLogout = () => {
        router.post('/logout');
    };

    const SidebarContent = () => (
        <div className="flex h-full flex-col bg-white border-r border-[#E6E3DC]">
            <div className="flex h-16 items-center justify-between border-b border-[#EFECE6] px-5">
                <Link href="/admin/dashboard" className="flex items-center gap-2.5">
                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-[#0F5132] text-white">
                        <Ticket size={18} weight="duotone" />
                    </span>
                    <div className="leading-tight">
                        <span className="block text-sm font-bold text-[#141413]">TicketInvite</span>
                        <span className="block text-[11px] text-[#5C5A55]">Meja Operasional</span>
                    </div>
                </Link>
                <button
                    type="button"
                    onClick={() => setSidebarOpen(false)}
                    aria-label="Tutup menu samping"
                    className="flex h-9 w-9 items-center justify-center rounded-lg text-[#5C5A55] hover:bg-[#F1EFEA] lg:hidden"
                >
                    <X size={18} weight="bold" />
                </button>
            </div>

            <nav className="flex-1 overflow-y-auto px-3 py-4 space-y-6" aria-label="Navigasi admin">
                {navGroups.map((group) => {
                    const visibleItems = group.items.filter((item) => item.roles.includes(role));
                    if (visibleItems.length === 0) return null;
                    return (
                        <div key={group.heading}>
                            <p className="px-3 text-[11px] font-semibold uppercase tracking-wider text-[#78756E]">
                                {group.heading}
                            </p>
                            <div className="mt-2 space-y-1">
                                {visibleItems.map((item) => {
                                    const Icon = item.icon;
                                    const active = url.startsWith(item.href);
                                    return (
                                        <Link
                                            key={item.href}
                                            href={item.href}
                                            onClick={() => setSidebarOpen(false)}
                                            className={`flex min-h-[42px] items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors ${
                                                active
                                                    ? 'bg-[#EAF5EF] text-[#0F5132]'
                                                    : 'text-[#45433E] hover:bg-[#F4F2ED] hover:text-[#141413]'
                                            }`}
                                        >
                                            <Icon size={19} weight={active ? 'duotone' : 'regular'} />
                                            <span>{item.label}</span>
                                        </Link>
                                    );
                                })}
                            </div>
                        </div>
                    );
                })}
            </nav>

            <div className="border-t border-[#EFECE6] p-4 space-y-3">
                <Link
                    href="/"
                    className="flex min-h-[38px] items-center justify-between rounded-lg border border-[#E6E3DC] bg-[#FAF9F7] px-3 py-2 text-xs font-medium text-[#45433E] hover:bg-[#F1EFEA]"
                >
                    <span>Lihat Portal Publik</span>
                    <ArrowSquareOut size={15} />
                </Link>

                <div className="flex items-center justify-between gap-2 pt-1">
                    <div className="min-w-0">
                        <p className="truncate text-sm font-semibold text-[#141413]">{user?.name}</p>
                        <p className="truncate text-xs text-[#5C5A55]">{ROLE_LABELS[role] || role}</p>
                    </div>
                    <button
                        type="button"
                        onClick={handleLogout}
                        title="Keluar"
                        aria-label="Keluar dari akun"
                        className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#E6E3DC] text-[#5C5A55] hover:border-[#FECACA] hover:bg-[#FEF2F2] hover:text-[#B91C1C] transition-colors"
                    >
                        <SignOut size={18} />
                    </button>
                </div>
            </div>
        </div>
    );

    return (
        <div className="min-h-screen bg-[#F8F7F4] text-[#141413] lg:pl-64">
            {/* Desktop Sidebar */}
            <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 lg:block">
                <SidebarContent />
            </aside>

            {/* Mobile Drawer */}
            {sidebarOpen && (
                <div
                    className="fixed inset-0 z-50 bg-[#141413]/40 lg:hidden"
                    onClick={(e) => {
                        if (e.target === e.currentTarget) setSidebarOpen(false);
                    }}
                >
                    <aside className="h-full w-72 max-w-[85vw]">
                        <SidebarContent />
                    </aside>
                </div>
            )}

            {/* Top Mobile Header + Page Header */}
            <header className="sticky top-0 z-20 border-b border-[#E6E3DC] bg-[#F8F7F4]/95 backdrop-blur-sm">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            onClick={() => setSidebarOpen(true)}
                            aria-label="Buka menu navigasi"
                            className="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-[#E6E3DC] bg-white text-[#141413] lg:hidden"
                        >
                            <List size={20} weight="bold" />
                        </button>
                        <div className="min-w-0">
                            <h1 className="truncate text-lg font-bold tracking-tight text-[#141413] sm:text-xl">
                                {title}
                            </h1>
                            {subtitle && (
                                <p className="truncate text-xs text-[#5C5A55] sm:text-sm">{subtitle}</p>
                            )}
                        </div>
                    </div>
                    {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
                </div>
            </header>

            <main className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">{children}</main>

            <FlashToast />
        </div>
    );
}
