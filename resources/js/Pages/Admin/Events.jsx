import { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowSquareOut,
    CalendarBlank,
    Clock,
    MagnifyingGlass,
    MapPin,
    PencilSimple,
    Plus,
    Trash,
} from '@phosphor-icons/react';
import { AdminLayout } from '../../layouts/AdminLayout';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { EmptyState } from '../../components/ui/EmptyState';
import { Field, Input, Select, Textarea } from '../../components/ui/Input';
import { Modal } from '../../components/ui/Modal';
import { formatDateID, formatTime } from '../../lib/utils';

const EMPTY_FORM = {
    event_name: '',
    category: 'Seminar',
    organizer: '',
    event_date: '',
    event_time: '09:00',
    event_end_time: '16:00',
    event_location: '',
    event_description: '',
    quota: 100,
    status: 'active',
    registration_open: true,
};

export default function Events({ events = [], filters }) {
    const [search, setSearch] = useState(filters?.search || '');
    const [statusFilter, setStatusFilter] = useState(filters?.status || 'all');
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm(EMPTY_FORM);

    const applyFilter = (nextSearch, nextStatus) => {
        router.get('/admin/events', { search: nextSearch, status: nextStatus }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        reset();
        clearErrors();
        setModalOpen(true);
    };

    const openEdit = (event) => {
        setEditing(event);
        clearErrors();
        setData({
            event_name: event.event_name || '',
            category: event.category || 'Seminar',
            organizer: event.organizer || '',
            event_date: event.event_date ? String(event.event_date).slice(0, 10) : '',
            event_time: formatTime(event.event_time) || '09:00',
            event_end_time: formatTime(event.event_end_time) || '',
            event_location: event.event_location || '',
            event_description: event.event_description || '',
            quota: event.quota ?? 0,
            status: event.status || 'active',
            registration_open: Boolean(event.registration_open),
        });
        setModalOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editing) {
            put(`/admin/events/${editing.id}`, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            post('/admin/events', {
                onSuccess: () => {
                    setModalOpen(false);
                    reset();
                },
            });
        }
    };

    const handleDelete = (event) => {
        if (!window.confirm(`Hapus acara "${event.event_name}" beserta seluruh undangan dan data kehadirannya?`)) return;
        router.delete(`/admin/events/${event.id}`);
    };

    return (
        <AdminLayout
            title="Daftar Acara"
            subtitle="Buat jadwal acara baru, atur kuota peserta, dan kelola status pendaftaran."
            actions={
                <Button size="sm" onClick={openCreate}>
                    <Plus size={16} weight="bold" />
                    Buat Acara Baru
                </Button>
            }
        >
            <Head title="Kelola Acara" />

            {/* Filter Bar */}
            <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyFilter(search, statusFilter);
                    }}
                    className="flex flex-1 max-w-md gap-2"
                >
                    <div className="relative flex-1">
                        <MagnifyingGlass size={17} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#78756E]" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari nama acara atau lokasi..."
                            className="pl-10"
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        Cari
                    </Button>
                </form>

                <div className="flex items-center gap-2">
                    <Select
                        value={statusFilter}
                        onChange={(e) => {
                            setStatusFilter(e.target.value);
                            applyFilter(search, e.target.value);
                        }}
                        className="w-44"
                        aria-label="Filter status acara"
                    >
                        <option value="all">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="draft">Draf</option>
                        <option value="completed">Selesai</option>
                    </Select>
                </div>
            </div>

            {events.length === 0 ? (
                <EmptyState
                    icon={CalendarBlank}
                    title="Belum ada acara"
                    description="Buat acara pertama Anda untuk mulai menerbitkan undangan dan membuka pendaftaran."
                    action={
                        <Button onClick={openCreate}>
                            <Plus size={16} weight="bold" />
                            Buat Acara Baru
                        </Button>
                    }
                />
            ) : (
                <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                    {events.map((event) => {
                        const totalPasses = (event.invitations_count || 0) + (event.approved_registrations_count || 0);
                        const rate = totalPasses > 0 ? Math.round((event.attendances_count / totalPasses) * 100) : 0;

                        return (
                            <Card key={event.id} className="flex flex-col justify-between">
                                <div className="p-5 sm:p-6">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <Badge
                                                tone={
                                                    event.status === 'active'
                                                        ? 'emerald'
                                                        : event.status === 'draft'
                                                        ? 'amber'
                                                        : 'neutral'
                                                }
                                            >
                                                {event.status === 'active' ? 'Aktif' : event.status === 'draft' ? 'Draf' : 'Selesai'}
                                            </Badge>
                                            <Badge tone="neutral">{event.category}</Badge>
                                        </div>
                                        <Link
                                            href={`/events/${event.slug}`}
                                            className="inline-flex items-center gap-1 text-xs font-medium text-[#0F5132] hover:underline"
                                        >
                                            Halaman Publik
                                            <ArrowSquareOut size={14} />
                                        </Link>
                                    </div>

                                    <h2 className="mt-3 text-lg font-bold text-[#141413]">{event.event_name}</h2>
                                    {event.organizer && <p className="text-xs text-[#5C5A55]">{event.organizer}</p>}

                                    <div className="mt-4 space-y-1.5 text-xs text-[#45433E]">
                                        <p className="flex items-center gap-2">
                                            <CalendarBlank size={15} className="text-[#0F5132] shrink-0" />
                                            {formatDateID(event.event_date)}
                                        </p>
                                        <p className="flex items-center gap-2">
                                            <Clock size={15} className="text-[#0F5132] shrink-0" />
                                            {formatTime(event.event_time)}
                                            {event.event_end_time ? ` - ${formatTime(event.event_end_time)}` : ''} WIB
                                        </p>
                                        <p className="flex items-center gap-2">
                                            <MapPin size={15} className="text-[#0F5132] shrink-0" />
                                            {event.event_location}
                                        </p>
                                    </div>

                                    <dl className="mt-5 grid grid-cols-3 gap-2 rounded-lg border border-[#EFECE6] bg-[#FAF9F7] p-3 text-center">
                                        <div>
                                            <dt className="text-[11px] text-[#5C5A55]">Undangan</dt>
                                            <dd className="font-mono text-sm font-semibold text-[#141413]">{event.invitations_count}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-[11px] text-[#5C5A55]">Registrasi</dt>
                                            <dd className="font-mono text-sm font-semibold text-[#141413]">
                                                {event.approved_registrations_count}
                                                {event.pending_registrations_count > 0 && (
                                                    <span className="ml-1 text-[11px] text-[#B45309]">(+{event.pending_registrations_count})</span>
                                                )}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-[11px] text-[#5C5A55]">Check-In</dt>
                                            <dd className="font-mono text-sm font-semibold text-[#0F5132]">
                                                {event.attendances_count} ({rate}%)
                                            </dd>
                                        </div>
                                    </dl>
                                </div>

                                <div className="flex items-center justify-between border-t border-[#EFECE6] bg-[#FAF9F7] px-5 py-3">
                                    <span className="text-xs text-[#5C5A55]">
                                        Kuota: {event.quota > 0 ? `${event.quota} kursi` : 'Tanpa batas'}
                                    </span>
                                    <div className="flex items-center gap-2">
                                        <Button variant="outline" size="sm" onClick={() => openEdit(event)}>
                                            <PencilSimple size={15} />
                                            Edit
                                        </Button>
                                        <Button variant="dangerOutline" size="sm" onClick={() => handleDelete(event)}>
                                            <Trash size={15} />
                                            Hapus
                                        </Button>
                                    </div>
                                </div>
                            </Card>
                        );
                    })}
                </div>
            )}

            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editing ? 'Edit Detail Acara' : 'Buat Acara Baru'}
                subtitle="Lengkapi informasi jadwal dan kuota peserta."
                size="lg"
            >
                <form onSubmit={handleSubmit} className="space-y-4">
                    <Field label="Nama Acara" htmlFor="ev-name" required error={errors.event_name}>
                        <Input
                            id="ev-name"
                            value={data.event_name}
                            onChange={(e) => setData('event_name', e.target.value)}
                            placeholder="Contoh: Seminar Nasional Teknologi 2026"
                            required
                        />
                    </Field>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Field label="Kategori" htmlFor="ev-cat" required error={errors.category}>
                            <Select id="ev-cat" value={data.category} onChange={(e) => setData('category', e.target.value)}>
                                <option value="Seminar">Seminar</option>
                                <option value="Workshop">Workshop</option>
                                <option value="Konferensi">Konferensi</option>
                                <option value="Forum Eksekutif">Forum Eksekutif</option>
                                <option value="Pelatihan">Pelatihan</option>
                                <option value="Seremoni">Seremoni</option>
                            </Select>
                        </Field>
                        <Field label="Penyelenggara" htmlFor="ev-org" error={errors.organizer}>
                            <Input
                                id="ev-org"
                                value={data.organizer}
                                onChange={(e) => setData('organizer', e.target.value)}
                                placeholder="Nama organisasi atau divisi"
                            />
                        </Field>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <Field label="Tanggal" htmlFor="ev-date" required error={errors.event_date}>
                            <Input
                                id="ev-date"
                                type="date"
                                value={data.event_date}
                                onChange={(e) => setData('event_date', e.target.value)}
                                required
                            />
                        </Field>
                        <Field label="Jam Mulai" htmlFor="ev-start" required error={errors.event_time}>
                            <Input
                                id="ev-start"
                                type="time"
                                value={data.event_time}
                                onChange={(e) => setData('event_time', e.target.value)}
                                required
                            />
                        </Field>
                        <Field label="Jam Selesai" htmlFor="ev-end" error={errors.event_end_time}>
                            <Input
                                id="ev-end"
                                type="time"
                                value={data.event_end_time}
                                onChange={(e) => setData('event_end_time', e.target.value)}
                            />
                        </Field>
                    </div>

                    <Field label="Lokasi" htmlFor="ev-loc" required error={errors.event_location}>
                        <Input
                            id="ev-loc"
                            value={data.event_location}
                            onChange={(e) => setData('event_location', e.target.value)}
                            placeholder="Gedung, ruangan, dan kota"
                            required
                        />
                    </Field>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Field label="Kuota Peserta (0 = Tanpa Batas)" htmlFor="ev-quota" error={errors.quota}>
                            <Input
                                id="ev-quota"
                                type="number"
                                min="0"
                                value={data.quota}
                                onChange={(e) => setData('quota', e.target.value)}
                            />
                        </Field>
                        <Field label="Status Acara" htmlFor="ev-status" required error={errors.status}>
                            <Select id="ev-status" value={data.status} onChange={(e) => setData('status', e.target.value)}>
                                <option value="active">Aktif</option>
                                <option value="draft">Draf</option>
                                <option value="completed">Selesai</option>
                            </Select>
                        </Field>
                    </div>

                    <Field label="Deskripsi Acara" htmlFor="ev-desc" error={errors.event_description}>
                        <Textarea
                            id="ev-desc"
                            rows={3}
                            value={data.event_description}
                            onChange={(e) => setData('event_description', e.target.value)}
                            placeholder="Ringkasan agenda, pembicara, atau ketentuan peserta"
                        />
                    </Field>

                    <label className="flex items-center gap-2.5 text-sm text-[#141413] cursor-pointer">
                        <input
                            type="checkbox"
                            checked={data.registration_open}
                            onChange={(e) => setData('registration_open', e.target.checked)}
                            className="h-4 w-4 rounded accent-[#0F5132]"
                        />
                        Buka formulir pendaftaran online untuk publik
                    </label>

                    <div className="flex justify-end gap-2 border-t border-[#EFECE6] pt-4">
                        <Button variant="outline" onClick={() => setModalOpen(false)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan Acara'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AdminLayout>
    );
}
