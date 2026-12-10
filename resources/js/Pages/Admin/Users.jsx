import { useState } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { PencilSimple, Plus, Trash } from '@phosphor-icons/react';
import { AdminLayout } from '../../layouts/AdminLayout';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { Field, Input, Select } from '../../components/ui/Input';
import { Modal } from '../../components/ui/Modal';
import { formatDateTimeID } from '../../lib/utils';

const ROLE_META = {
    super_admin: { label: 'Super Admin', tone: 'emerald' },
    admin: { label: 'Admin Acara', tone: 'slate' },
    operator: { label: 'Operator Scan', tone: 'neutral' },
};

export default function Users({ users = [] }) {
    const { auth } = usePage().props;
    const currentUserId = auth?.user?.id;
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState(null);

    const form = useForm({
        username: '',
        name: '',
        email: '',
        password: '',
        role: 'operator',
        is_active: true,
    });

    const openCreate = () => {
        setEditing(null);
        form.reset();
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (u) => {
        setEditing(u);
        form.clearErrors();
        form.setData({
            username: u.username,
            name: u.name,
            email: u.email,
            password: '',
            role: u.role,
            is_active: Boolean(u.is_active),
        });
        setModalOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editing) {
            form.put(`/admin/users/${editing.id}`, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/admin/users', {
                onSuccess: () => {
                    setModalOpen(false);
                    form.reset();
                },
            });
        }
    };

    const handleDelete = (u) => {
        if (!window.confirm(`Hapus akun ${u.name} (${u.username})?`)) return;
        router.delete(`/admin/users/${u.id}`, { preserveScroll: true });
    };

    return (
        <AdminLayout
            title="Kelola Admin & Peran"
            subtitle="Atur akun panitia dan hak akses untuk Super Admin, Admin Acara, dan Operator Scanner."
            actions={
                <Button size="sm" onClick={openCreate}>
                    <Plus size={16} weight="bold" />
                    Tambah Akun
                </Button>
            }
        >
            <Head title="Kelola Admin" />

            <Card className="overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-[#EFECE6] bg-[#FAF9F7] text-xs font-semibold uppercase tracking-wider text-[#5C5A55]">
                            <tr>
                                <th className="px-5 py-3.5">Pengguna</th>
                                <th className="px-5 py-3.5">Username</th>
                                <th className="px-5 py-3.5">Peran</th>
                                <th className="px-5 py-3.5">Status</th>
                                <th className="px-5 py-3.5">Login Terakhir</th>
                                <th className="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#EFECE6]">
                            {users.map((u) => {
                                const meta = ROLE_META[u.role] || ROLE_META.operator;
                                return (
                                    <tr key={u.id} className="hover:bg-[#FAF9F7]/70">
                                        <td className="px-5 py-3.5">
                                            <p className="font-semibold text-[#141413]">
                                                {u.name}
                                                {u.id === currentUserId && (
                                                    <span className="ml-2 text-xs font-normal text-[#0F5132]">(Anda)</span>
                                                )}
                                            </p>
                                            <p className="text-xs text-[#5C5A55]">{u.email}</p>
                                        </td>
                                        <td className="px-5 py-3.5 font-mono text-xs text-[#141413]">{u.username}</td>
                                        <td className="px-5 py-3.5">
                                            <Badge tone={meta.tone}>{meta.label}</Badge>
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <Badge tone={u.is_active ? 'emerald' : 'crimson'}>
                                                {u.is_active ? 'Aktif' : 'Nonaktif'}
                                            </Badge>
                                        </td>
                                        <td className="px-5 py-3.5 text-xs text-[#5C5A55]">
                                            {u.last_login ? formatDateTimeID(u.last_login) : 'Belum pernah'}
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <div className="flex items-center justify-end gap-1.5">
                                                <Button variant="outline" size="sm" onClick={() => openEdit(u)}>
                                                    <PencilSimple size={15} />
                                                    Edit
                                                </Button>
                                                {u.id !== currentUserId && (
                                                    <Button variant="dangerOutline" size="sm" onClick={() => handleDelete(u)}>
                                                        <Trash size={15} />
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </Card>

            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editing ? `Edit Akun: ${editing.username}` : 'Tambah Akun Panitia'}
            >
                <form onSubmit={handleSubmit} className="space-y-4">
                    {!editing && (
                        <Field label="Username" htmlFor="u-username" required error={form.errors.username}>
                            <Input
                                id="u-username"
                                value={form.data.username}
                                onChange={(e) => form.setData('username', e.target.value)}
                                placeholder="huruf kecil, angka, atau strip"
                                required
                            />
                        </Field>
                    )}

                    <Field label="Nama Lengkap" htmlFor="u-name" required error={form.errors.name}>
                        <Input
                            id="u-name"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            required
                        />
                    </Field>

                    <Field label="Email" htmlFor="u-email" required error={form.errors.email}>
                        <Input
                            id="u-email"
                            type="email"
                            value={form.data.email}
                            onChange={(e) => form.setData('email', e.target.value)}
                            required
                        />
                    </Field>

                    <Field
                        label={editing ? 'Kata Sandi Baru (Kosongkan jika tidak diubah)' : 'Kata Sandi'}
                        htmlFor="u-pass"
                        required={!editing}
                        error={form.errors.password}
                    >
                        <Input
                            id="u-pass"
                            type="password"
                            value={form.data.password}
                            onChange={(e) => form.setData('password', e.target.value)}
                            required={!editing}
                        />
                    </Field>

                    <Field label="Peran Akses" htmlFor="u-role" required error={form.errors.role}>
                        <Select id="u-role" value={form.data.role} onChange={(e) => form.setData('role', e.target.value)}>
                            <option value="operator">Operator Scan (Dashboard, Scanner, Laporan)</option>
                            <option value="admin">Admin Acara (Kelola Acara, Undangan, Pendaftaran)</option>
                            <option value="super_admin">Super Admin (Kontrol Penuh Sistem)</option>
                        </Select>
                    </Field>

                    {editing && (
                        <label className="flex items-center gap-2 text-sm text-[#141413] cursor-pointer">
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) => form.setData('is_active', e.target.checked)}
                                className="h-4 w-4 rounded accent-[#0F5132]"
                            />
                            Akun aktif dan diperbolehkan masuk
                        </label>
                    )}

                    <div className="flex justify-end gap-2 border-t border-[#EFECE6] pt-4">
                        <Button variant="outline" onClick={() => setModalOpen(false)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Buat Akun'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AdminLayout>
    );
}
