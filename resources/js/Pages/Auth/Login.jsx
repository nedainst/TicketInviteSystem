import { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Eye, EyeSlash, LockSimple, Ticket } from '@phosphor-icons/react';
import { Button } from '../../components/ui/Button';
import { Card, CardBody } from '../../components/ui/Card';
import { Field, Input } from '../../components/ui/Input';

const DEMO_ACCOUNTS = [
    { role: 'Super Admin', username: 'admin', pass: 'admin123' },
    { role: 'Admin Acara', username: 'panitia', pass: 'admin123' },
    { role: 'Operator Scan', username: 'scanner', pass: 'admin123' },
];

export default function Login() {
    const [showPassword, setShowPassword] = useState(false);
    const { data, setData, post, processing, errors } = useForm({
        login: '',
        password: '',
        remember: false,
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/login');
    };

    const fillDemo = (username, pass) => {
        setData({ login: username, password: pass, remember: true });
    };

    return (
        <div className="min-h-screen flex flex-col justify-center bg-[#F8F7F4] px-4 py-12 sm:px-6">
            <Head title="Masuk Panel Panitia" />

            <div className="mx-auto w-full max-w-md">
                <Link
                    href="/"
                    className="inline-flex items-center gap-1.5 text-sm font-medium text-[#5C5A55] hover:text-[#141413]"
                >
                    <ArrowLeft size={16} />
                    Kembali ke Portal Publik
                </Link>

                <div className="mt-6 flex items-center gap-3">
                    <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-[#0F5132] text-white">
                        <Ticket size={24} weight="duotone" />
                    </span>
                    <div>
                        <h1 className="text-xl font-bold tracking-tight text-[#141413]">Masuk Panel Panitia</h1>
                        <p className="text-xs text-[#5C5A55]">Akses manajemen acara, undangan, dan scanner QR.</p>
                    </div>
                </div>

                <Card className="mt-6">
                    <CardBody>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            <Field label="Username atau Email" htmlFor="login-input" required error={errors.login}>
                                <Input
                                    id="login-input"
                                    autoComplete="username"
                                    value={data.login}
                                    onChange={(e) => setData('login', e.target.value)}
                                    placeholder="admin"
                                    error={errors.login}
                                    required
                                />
                            </Field>

                            <Field label="Kata Sandi" htmlFor="password-input" required error={errors.password}>
                                <div className="relative">
                                    <Input
                                        id="password-input"
                                        type={showPassword ? 'text' : 'password'}
                                        autoComplete="current-password"
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        placeholder="Masukkan kata sandi"
                                        className="pr-11"
                                        error={errors.password}
                                        required
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword((v) => !v)}
                                        aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                                        className="absolute right-2 top-1/2 -translate-y-1/2 flex h-9 w-9 items-center justify-center rounded-md text-[#5C5A55] hover:text-[#141413]"
                                    >
                                        {showPassword ? <EyeSlash size={18} /> : <Eye size={18} />}
                                    </button>
                                </div>
                            </Field>

                            <label className="flex items-center gap-2 text-sm text-[#45433E] cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={data.remember}
                                    onChange={(e) => setData('remember', e.target.checked)}
                                    className="h-4 w-4 rounded accent-[#0F5132]"
                                />
                                Ingat sesi saya di perangkat ini
                            </label>

                            <Button type="submit" size="lg" className="w-full" disabled={processing}>
                                <LockSimple size={18} weight="duotone" />
                                {processing ? 'Memverifikasi...' : 'Masuk ke Dashboard'}
                            </Button>
                        </form>
                    </CardBody>
                </Card>

                {/* Local Seeder Quick-Fill */}
                <div className="mt-5 rounded-xl border border-[#E6E3DC] bg-white p-4">
                    <p className="text-xs font-semibold uppercase tracking-wider text-[#5C5A55]">
                        Akun Bawaan Seeder (Klik untuk isi cepat)
                    </p>
                    <div className="mt-2.5 grid grid-cols-3 gap-2">
                        {DEMO_ACCOUNTS.map((acc) => (
                            <button
                                key={acc.username}
                                type="button"
                                onClick={() => fillDemo(acc.username, acc.pass)}
                                className="rounded-lg border border-[#E6E3DC] bg-[#FAF9F7] px-2.5 py-2 text-left transition-colors hover:border-[#0F5132] hover:bg-[#EAF5EF]"
                            >
                                <span className="block text-xs font-semibold text-[#141413]">{acc.role}</span>
                                <span className="block font-mono text-[11px] text-[#5C5A55]">{acc.username}</span>
                            </button>
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}
