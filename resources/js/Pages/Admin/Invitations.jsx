import { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    BellRinging,
    Check,
    Copy,
    DownloadSimple,
    EnvelopeSimple,
    MagnifyingGlass,
    PaperPlaneTilt,
    Plus,
    QrCode,
    Trash,
    UploadSimple,
} from '@phosphor-icons/react';
import { AdminLayout } from '../../layouts/AdminLayout';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { EmptyState } from '../../components/ui/EmptyState';
import { Field, Input, Select } from '../../components/ui/Input';
import { Modal } from '../../components/ui/Modal';
import { formatDateTimeID } from '../../lib/utils';

export default function Invitations({ invitations, events = [], mailConfig, filters }) {
    const [search, setSearch] = useState(filters?.search || '');
    const [eventId, setEventId] = useState(filters?.event_id || 'all');
    const [rsvp, setRsvp] = useState(filters?.rsvp || 'all');
    const [createOpen, setCreateOpen] = useState(false);
    const [importOpen, setImportOpen] = useState(false);
    const [emailModalOpen, setEmailModalOpen] = useState(false);
    const [emailTab, setEmailTab] = useState('bulk');
    const [copiedId, setCopiedId] = useState(null);
    const [sendingId, setSendingId] = useState(null);

    const createForm = useForm({
        event_id: events[0]?.id || '',
        guest_name: '',
        guest_email: '',
        guest_phone: '',
        guest_organization: '',
        ticket_tier: 'Reguler',
        send_email: true,
    });

    const importForm = useForm({
        event_id: events[0]?.id || '',
        csv_file: null,
    });

    const bulkMailForm = useForm({
        event_id: events[0]?.id || '',
        mode: 'unsent',
    });

    const reminderForm = useForm({
        event_id: events[0]?.id || '',
        reminder_type: 'H-1',
    });

    const testMailForm = useForm({
        test_email: '',
    });

    const applyFilter = (nextSearch, nextEvent, nextRsvp) => {
        router.get(
            '/admin/invitations',
            { search: nextSearch, event_id: nextEvent, rsvp: nextRsvp },
            { preserveState: true, replace: true }
        );
    };

    const handleCreate = (e) => {
        e.preventDefault();
        createForm.post('/admin/invitations', {
            onSuccess: () => {
                setCreateOpen(false);
                createForm.reset('guest_name', 'guest_email', 'guest_phone', 'guest_organization');
            },
        });
    };

    const handleImport = (e) => {
        e.preventDefault();
        importForm.post('/admin/invitations/import', {
            forceFormData: true,
            onSuccess: () => {
                setImportOpen(false);
                importForm.reset('csv_file');
            },
        });
    };

    const handleSendSingleEmail = (inv) => {
        if (!inv.guest_email) return;
        setSendingId(inv.id);
        router.post(
            `/admin/invitations/${inv.id}/send-email`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setSendingId(null),
            }
        );
    };

    const handleBulkEmail = (e) => {
        e.preventDefault();
        bulkMailForm.post('/admin/invitations/send-bulk-email', {
            preserveScroll: true,
            onSuccess: () => setEmailModalOpen(false),
        });
    };

    const handleSendReminders = (e) => {
        e.preventDefault();
        reminderForm.post('/admin/invitations/send-reminders', {
            preserveScroll: true,
            onSuccess: () => setEmailModalOpen(false),
        });
    };

    const handleTestEmail = (e) => {
        e.preventDefault();
        testMailForm.post('/admin/invitations/test-email', {
            preserveScroll: true,
            onSuccess: () => testMailForm.reset(),
        });
    };

    const copyTicketUrl = async (inv) => {
        const url = `${window.location.origin}/ticket/${inv.invitation_code}`;
        try {
            await navigator.clipboard.writeText(url);
            setCopiedId(inv.id);
            setTimeout(() => setCopiedId(null), 2000);
        } catch {
            // ignore
        }
    };

    const handleDelete = (inv) => {
        if (!window.confirm(`Hapus undangan ${inv.invitation_code} atas nama ${inv.guest_name}?`)) return;
        router.delete(`/admin/invitations/${inv.id}`, { preserveScroll: true });
    };

    const rows = invitations?.data || [];

    return (
        <AdminLayout
            title="Undangan Tamu"
            subtitle="Terbitkan undangan, kirim tiket QR ke email tamu, dan kirim pengingat acara."
            actions={
                <>
                    <Button variant="outline" size="sm" onClick={() => setEmailModalOpen(true)}>
                        <PaperPlaneTilt size={16} weight="duotone" />
                        Kirim Email &amp; Pengingat
                    </Button>
                    <Button variant="outline" size="sm" onClick={() => setImportOpen(true)}>
                        <UploadSimple size={16} />
                        Impor CSV
                    </Button>
                    <Button size="sm" onClick={() => setCreateOpen(true)}>
                        <Plus size={16} weight="bold" />
                        Tambah Undangan
                    </Button>
                </>
            }
        >
            <Head title="Undangan Tamu" />

            {/* Mail Driver Notice */}
            {mailConfig?.mailer === 'log' && (
                <div className="mb-5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#FDE68A] bg-[#FEFCE8] px-4 py-3 text-xs text-[#854D0E]">
                    <span>
                        Mode email saat ini menggunakan <strong className="font-mono">MAIL_MAILER=log</strong> (email uji coba tersimpan di <span className="font-mono">storage/logs/laravel.log</span>). Ubah ke <strong className="font-mono">smtp</strong> di file <span className="font-mono">.env</span> untuk mengirim ke kotak masuk Gmail/SMTP asli.
                    </span>
                    <button
                        type="button"
                        onClick={() => {
                            setEmailTab('test');
                            setEmailModalOpen(true);
                        }}
                        className="font-semibold underline underline-offset-2 hover:text-[#713F12]"
                    >
                        Uji Kirim Email
                    </button>
                </div>
            )}

            {/* Filter Bar */}
            <div className="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyFilter(search, eventId, rsvp);
                    }}
                    className="flex flex-1 max-w-md gap-2"
                >
                    <div className="relative flex-1">
                        <MagnifyingGlass size={17} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#78756E]" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari nama, email, instansi, atau kode..."
                            className="pl-10"
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        Cari
                    </Button>
                </form>

                <div className="flex flex-wrap items-center gap-2">
                    <Select
                        value={eventId}
                        onChange={(e) => {
                            setEventId(e.target.value);
                            applyFilter(search, e.target.value, rsvp);
                        }}
                        className="w-56"
                        aria-label="Filter acara"
                    >
                        <option value="all">Semua Acara</option>
                        {events.map((ev) => (
                            <option key={ev.id} value={ev.id}>
                                {ev.event_name}
                            </option>
                        ))}
                    </Select>

                    <Select
                        value={rsvp}
                        onChange={(e) => {
                            setRsvp(e.target.value);
                            applyFilter(search, eventId, e.target.value);
                        }}
                        className="w-40"
                        aria-label="Filter RSVP"
                    >
                        <option value="all">Semua RSVP</option>
                        <option value="confirmed">Hadir</option>
                        <option value="pending">Menunggu</option>
                        <option value="declined">Berhalangan</option>
                    </Select>
                </div>
            </div>

            {rows.length === 0 ? (
                <EmptyState
                    icon={EnvelopeSimple}
                    title="Belum ada undangan"
                    description="Tambahkan undangan baru atau impor daftar tamu dalam jumlah banyak menggunakan file CSV."
                    action={
                        <Button onClick={() => setCreateOpen(true)}>
                            <Plus size={16} weight="bold" />
                            Tambah Undangan
                        </Button>
                    }
                />
            ) : (
                <Card className="overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-[#EFECE6] bg-[#FAF9F7] text-xs font-semibold uppercase tracking-wider text-[#5C5A55]">
                                <tr>
                                    <th className="px-5 py-3.5">Tamu</th>
                                    <th className="px-5 py-3.5">Acara &amp; Kategori</th>
                                    <th className="px-5 py-3.5">Kode Tiket</th>
                                    <th className="px-5 py-3.5">Status</th>
                                    <th className="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#EFECE6]">
                                {rows.map((inv) => (
                                    <tr key={inv.id} className="hover:bg-[#FAF9F7]/70">
                                        <td className="px-5 py-3.5">
                                            <p className="font-semibold text-[#141413]">{inv.guest_name}</p>
                                            <p className="text-xs text-[#5C5A55]">{inv.guest_email || 'Tanpa email'}</p>
                                            {inv.guest_organization && (
                                                <p className="text-[11px] text-[#78756E]">{inv.guest_organization}</p>
                                            )}
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <p className="max-w-xs truncate font-medium text-[#141413]">{inv.event?.event_name}</p>
                                            <span className="text-xs text-[#5C5A55]">{inv.ticket_tier}</span>
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <p className="font-mono text-xs font-semibold text-[#141413]">
                                                {inv.invitation_code}
                                            </p>
                                            {inv.email_sent_at ? (
                                                <p className="mt-0.5 text-[11px] text-[#0F5132]">
                                                    Terkirim {formatDateTimeID(inv.email_sent_at)}
                                                </p>
                                            ) : (
                                                <p className="mt-0.5 text-[11px] text-[#78756E]">Email belum dikirim</p>
                                            )}
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <div className="flex flex-wrap gap-1.5">
                                                <Badge
                                                    tone={
                                                        inv.rsvp_status === 'confirmed'
                                                            ? 'emerald'
                                                            : inv.rsvp_status === 'declined'
                                                            ? 'crimson'
                                                            : 'amber'
                                                    }
                                                >
                                                    {inv.rsvp_status === 'confirmed'
                                                        ? 'RSVP Hadir'
                                                        : inv.rsvp_status === 'declined'
                                                        ? 'Berhalangan'
                                                        : 'Belum RSVP'}
                                                </Badge>
                                                {inv.attendance && <Badge tone="slate">Check-In</Badge>}
                                            </div>
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <div className="flex items-center justify-end gap-1.5">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    disabled={!inv.guest_email || sendingId === inv.id}
                                                    onClick={() => handleSendSingleEmail(inv)}
                                                    title={inv.guest_email ? `Kirim undangan ke ${inv.guest_email}` : 'Tamu tidak memiliki email'}
                                                >
                                                    <PaperPlaneTilt size={15} weight="duotone" />
                                                    {sendingId === inv.id
                                                        ? 'Mengirim...'
                                                        : inv.email_sent_at
                                                        ? 'Kirim Ulang'
                                                        : 'Kirim Email'}
                                                </Button>
                                                <Link
                                                    href={`/ticket/${inv.invitation_code}`}
                                                    target="_blank"
                                                    className="inline-flex h-9 items-center gap-1 rounded-lg border border-[#D8D4CA] bg-white px-2.5 text-xs font-medium text-[#141413] hover:bg-[#F1EFEA]"
                                                >
                                                    <QrCode size={15} />
                                                    Tiket
                                                </Link>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() => copyTicketUrl(inv)}
                                                    title="Salin tautan tiket"
                                                >
                                                    {copiedId === inv.id ? <Check size={15} weight="bold" /> : <Copy size={15} />}
                                                </Button>
                                                <Button
                                                    variant="dangerOutline"
                                                    size="sm"
                                                    onClick={() => handleDelete(inv)}
                                                    title="Hapus undangan"
                                                >
                                                    <Trash size={15} />
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {invitations?.links?.length > 3 && (
                        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-[#EFECE6] px-5 py-3">
                            <p className="text-xs text-[#5C5A55]">
                                Menampilkan {invitations.from || 0} sampai {invitations.to || 0} dari {invitations.total} undangan
                            </p>
                            <div className="flex gap-1">
                                {invitations.links.map((link, idx) => (
                                    <Link
                                        key={idx}
                                        href={link.url || '#'}
                                        preserveScroll
                                        className={`rounded-md px-3 py-1.5 text-xs font-medium ${
                                            link.active
                                                ? 'bg-[#0F5132] text-white'
                                                : link.url
                                                ? 'border border-[#E6E3DC] bg-white text-[#141413] hover:bg-[#F1EFEA]'
                                                : 'text-[#A09D95] pointer-events-none'
                                        }`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </Card>
            )}

            {/* Create Single Invitation Modal */}
            <Modal
                open={createOpen}
                onClose={() => setCreateOpen(false)}
                title="Tambah Undangan Tamu"
                subtitle="Kode QR unik akan dibuat secara otomatis."
            >
                <form onSubmit={handleCreate} className="space-y-4">
                    <Field label="Pilih Acara" htmlFor="inv-event" required error={createForm.errors.event_id}>
                        <Select
                            id="inv-event"
                            value={createForm.data.event_id}
                            onChange={(e) => createForm.setData('event_id', e.target.value)}
                            required
                        >
                            {events.map((ev) => (
                                <option key={ev.id} value={ev.id}>
                                    {ev.event_name}
                                </option>
                            ))}
                        </Select>
                    </Field>

                    <Field label="Nama Tamu" htmlFor="inv-name" required error={createForm.errors.guest_name}>
                        <Input
                            id="inv-name"
                            value={createForm.data.guest_name}
                            onChange={(e) => createForm.setData('guest_name', e.target.value)}
                            placeholder="Nama lengkap tamu"
                            required
                        />
                    </Field>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Field label="Email" htmlFor="inv-email" error={createForm.errors.guest_email}>
                            <Input
                                id="inv-email"
                                type="email"
                                value={createForm.data.guest_email}
                                onChange={(e) => createForm.setData('guest_email', e.target.value)}
                                placeholder="tamu@instansi.id"
                            />
                        </Field>
                        <Field label="No. Telepon" htmlFor="inv-phone" error={createForm.errors.guest_phone}>
                            <Input
                                id="inv-phone"
                                value={createForm.data.guest_phone}
                                onChange={(e) => createForm.setData('guest_phone', e.target.value)}
                                placeholder="0812xxxxxxxx"
                            />
                        </Field>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Field label="Instansi / Perusahaan" htmlFor="inv-org" error={createForm.errors.guest_organization}>
                            <Input
                                id="inv-org"
                                value={createForm.data.guest_organization}
                                onChange={(e) => createForm.setData('guest_organization', e.target.value)}
                                placeholder="Asal instansi"
                            />
                        </Field>
                        <Field label="Kategori Tiket" htmlFor="inv-tier" required error={createForm.errors.ticket_tier}>
                            <Select
                                id="inv-tier"
                                value={createForm.data.ticket_tier}
                                onChange={(e) => createForm.setData('ticket_tier', e.target.value)}
                            >
                                <option value="Reguler">Reguler</option>
                                <option value="VIP">VIP</option>
                                <option value="Pembicara">Pembicara</option>
                                <option value="Panitia">Panitia</option>
                                <option value="Media">Media</option>
                            </Select>
                        </Field>
                    </div>

                    <label className="flex items-center gap-2.5 rounded-lg border border-[#E6E3DC] bg-[#FAF9F7] px-3.5 py-2.5 text-sm text-[#141413] cursor-pointer">
                        <input
                            type="checkbox"
                            checked={createForm.data.send_email}
                            onChange={(e) => createForm.setData('send_email', e.target.checked)}
                            className="h-4 w-4 rounded accent-[#0F5132]"
                        />
                        Kirim email undangan otomatis ke alamat email tamu
                    </label>

                    <div className="flex justify-end gap-2 border-t border-[#EFECE6] pt-4">
                        <Button variant="outline" onClick={() => setCreateOpen(false)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={createForm.processing}>
                            {createForm.processing ? 'Memproses...' : 'Terbitkan Undangan'}
                        </Button>
                    </div>
                </form>
            </Modal>

            {/* Bulk Email, Reminders, and Test Mail Modal */}
            <Modal
                open={emailModalOpen}
                onClose={() => setEmailModalOpen(false)}
                title="Pusat Pengiriman Email"
                subtitle="Kirim undangan massal, pengingat acara, atau uji konfigurasi email."
                size="md"
            >
                <div className="mb-5 flex gap-1.5 border-b border-[#EFECE6] pb-3">
                    {[
                        { key: 'bulk', label: 'Undangan Massal' },
                        { key: 'reminder', label: 'Pengingat Acara' },
                        { key: 'test', label: 'Uji Konfigurasi' },
                    ].map((tab) => (
                        <button
                            key={tab.key}
                            type="button"
                            onClick={() => setEmailTab(tab.key)}
                            className={`rounded-lg px-3 py-2 text-xs font-semibold transition-colors ${
                                emailTab === tab.key
                                    ? 'bg-[#0F5132] text-white'
                                    : 'bg-[#F1EFEA] text-[#45433E] hover:bg-[#E6E3DC]'
                            }`}
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>

                {emailTab === 'bulk' && (
                    <form onSubmit={handleBulkEmail} className="space-y-4">
                        <Field label="Pilih Acara" htmlFor="bulk-ev" required>
                            <Select
                                id="bulk-ev"
                                value={bulkMailForm.data.event_id}
                                onChange={(e) => bulkMailForm.setData('event_id', e.target.value)}
                                required
                            >
                                {events.map((ev) => (
                                    <option key={ev.id} value={ev.id}>
                                        {ev.event_name}
                                    </option>
                                ))}
                            </Select>
                        </Field>

                        <Field label="Target Penerima" htmlFor="bulk-mode" required>
                            <Select
                                id="bulk-mode"
                                value={bulkMailForm.data.mode}
                                onChange={(e) => bulkMailForm.setData('mode', e.target.value)}
                            >
                                <option value="unsent">Hanya tamu yang belum pernah dikirimi email</option>
                                <option value="all">Semua tamu yang memiliki alamat email (kirim ulang)</option>
                            </Select>
                        </Field>

                        <div className="flex justify-end gap-2 border-t border-[#EFECE6] pt-4">
                            <Button variant="outline" onClick={() => setEmailModalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={bulkMailForm.processing}>
                                <PaperPlaneTilt size={16} weight="duotone" />
                                {bulkMailForm.processing ? 'Mengirim...' : 'Kirim Undangan Massal'}
                            </Button>
                        </div>
                    </form>
                )}

                {emailTab === 'reminder' && (
                    <form onSubmit={handleSendReminders} className="space-y-4">
                        <Field label="Pilih Acara" htmlFor="rem-ev" required>
                            <Select
                                id="rem-ev"
                                value={reminderForm.data.event_id}
                                onChange={(e) => reminderForm.setData('event_id', e.target.value)}
                                required
                            >
                                {events.map((ev) => (
                                    <option key={ev.id} value={ev.id}>
                                        {ev.event_name}
                                    </option>
                                ))}
                            </Select>
                        </Field>

                        <Field label="Jenis Pengingat" htmlFor="rem-type" required>
                            <Select
                                id="rem-type"
                                value={reminderForm.data.reminder_type}
                                onChange={(e) => reminderForm.setData('reminder_type', e.target.value)}
                            >
                                <option value="H-3">Pengingat H-3 (3 hari sebelum acara)</option>
                                <option value="H-1">Pengingat H-1 (1 hari sebelum acara)</option>
                            </Select>
                        </Field>

                        <p className="text-xs text-[#5C5A55]">
                            Tamu yang sudah mengonfirmasi berhalangan hadir atau sudah menerima pengingat hari ini akan dilewati otomatis.
                        </p>

                        <div className="flex justify-end gap-2 border-t border-[#EFECE6] pt-4">
                            <Button variant="outline" onClick={() => setEmailModalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={reminderForm.processing}>
                                <BellRinging size={16} weight="duotone" />
                                {reminderForm.processing ? 'Mengirim...' : 'Kirim Pengingat'}
                            </Button>
                        </div>
                    </form>
                )}

                {emailTab === 'test' && (
                    <form onSubmit={handleTestEmail} className="space-y-4">
                        <div className="rounded-lg border border-[#E6E3DC] bg-[#FAF9F7] p-3.5 text-xs space-y-1">
                            <p>
                                <span className="text-[#5C5A55]">Mailer Aktif:</span>{' '}
                                <strong className="font-mono text-[#141413]">{mailConfig?.mailer}</strong>
                            </p>
                            <p>
                                <span className="text-[#5C5A55]">Pengirim (From):</span>{' '}
                                <strong className="font-mono text-[#141413]">
                                    {mailConfig?.from_name} &lt;{mailConfig?.from_address}&gt;
                                </strong>
                            </p>
                        </div>

                        <Field label="Alamat Email Tujuan Uji Coba" htmlFor="test-email" required error={testMailForm.errors.test_email}>
                            <Input
                                id="test-email"
                                type="email"
                                value={testMailForm.data.test_email}
                                onChange={(e) => testMailForm.setData('test_email', e.target.value)}
                                placeholder="emailanda@gmail.com"
                                required
                            />
                        </Field>

                        <div className="flex justify-end gap-2 border-t border-[#EFECE6] pt-4">
                            <Button variant="outline" onClick={() => setEmailModalOpen(false)}>
                                Tutup
                            </Button>
                            <Button type="submit" disabled={testMailForm.processing}>
                                <PaperPlaneTilt size={16} weight="duotone" />
                                {testMailForm.processing ? 'Mengirim...' : 'Kirim Email Uji Coba'}
                            </Button>
                        </div>
                    </form>
                )}
            </Modal>

            {/* Bulk CSV Import Modal */}
            <Modal
                open={importOpen}
                onClose={() => setImportOpen(false)}
                title="Impor Tamu Massal (CSV)"
                subtitle="Unggah file CSV dengan kolom: guest_name, guest_email, guest_phone, guest_organization, ticket_tier."
            >
                <form onSubmit={handleImport} className="space-y-4">
                    <div className="flex items-center justify-between rounded-lg border border-[#E6E3DC] bg-[#FAF9F7] px-4 py-3">
                        <span className="text-xs text-[#45433E]">Butuh contoh format kolom yang benar?</span>
                        <a
                            href="/admin/invitations/template"
                            className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0F5132] hover:underline"
                        >
                            <DownloadSimple size={15} weight="bold" />
                            Unduh Template CSV
                        </a>
                    </div>

                    <Field label="Pilih Acara Tujuan" htmlFor="imp-event" required error={importForm.errors.event_id}>
                        <Select
                            id="imp-event"
                            value={importForm.data.event_id}
                            onChange={(e) => importForm.setData('event_id', e.target.value)}
                            required
                        >
                            {events.map((ev) => (
                                <option key={ev.id} value={ev.id}>
                                    {ev.event_name}
                                </option>
                            ))}
                        </Select>
                    </Field>

                    <Field label="File CSV" htmlFor="imp-file" required error={importForm.errors.csv_file}>
                        <input
                            id="imp-file"
                            type="file"
                            accept=".csv,text/csv"
                            onChange={(e) => importForm.setData('csv_file', e.target.files?.[0] || null)}
                            className="block w-full rounded-lg border border-[#D8D4CA] bg-white p-2.5 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-[#EAF5EF] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#0F5132]"
                            required
                        />
                    </Field>

                    <div className="flex justify-end gap-2 border-t border-[#EFECE6] pt-4">
                        <Button variant="outline" onClick={() => setImportOpen(false)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={importForm.processing}>
                            {importForm.processing ? 'Mengimpor...' : 'Mulai Impor'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AdminLayout>
    );
}
