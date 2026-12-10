import { useEffect, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { CheckCircle, Info, WarningCircle, X } from '@phosphor-icons/react';

export function FlashToast() {
    const { flash } = usePage().props;
    const [visible, setVisible] = useState(false);

    const type = flash?.success ? 'success' : flash?.error ? 'error' : flash?.info ? 'info' : null;
    const message = flash?.success || flash?.error || flash?.info || '';

    useEffect(() => {
        if (!message) {
            setVisible(false);
            return;
        }
        setVisible(true);
        const timer = setTimeout(() => setVisible(false), 5500);
        return () => clearTimeout(timer);
    }, [message, flash]);

    if (!visible || !type) return null;

    const styles = {
        success: {
            wrap: 'border-[#CBE5D6] bg-[#EAF5EF] text-[#0F5132]',
            Icon: CheckCircle,
        },
        error: {
            wrap: 'border-[#FECACA] bg-[#FEF2F2] text-[#991B1B]',
            Icon: WarningCircle,
        },
        info: {
            wrap: 'border-[#D1DEEB] bg-[#F0F5FA] text-[#1E3A5F]',
            Icon: Info,
        },
    }[type];

    const Icon = styles.Icon;

    return (
        <div className="no-print fixed bottom-5 right-5 z-50 max-w-md animate-[fadeIn_0.2s_ease-out]">
            <div className={`flex items-start gap-3 rounded-xl border px-4 py-3.5 shadow-lg ${styles.wrap}`} role="status">
                <Icon size={20} weight="fill" className="mt-0.5 shrink-0" />
                <p className="text-sm font-medium leading-snug">{message}</p>
                <button
                    type="button"
                    onClick={() => setVisible(false)}
                    aria-label="Tutup notifikasi"
                    className="ml-2 shrink-0 rounded-md p-1 opacity-75 hover:opacity-100"
                >
                    <X size={16} weight="bold" />
                </button>
            </div>
        </div>
    );
}
