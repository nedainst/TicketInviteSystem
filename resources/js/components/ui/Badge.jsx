import { cn } from '../../lib/utils';

const TONES = {
    neutral: 'bg-[#F1EFEA] text-[#45433E] border-[#E2DFD7]',
    emerald: 'bg-[#EAF5EF] text-[#0F5132] border-[#CBE5D6]',
    amber: 'bg-[#FEF3C7] text-[#92400E] border-[#FDE68A]',
    crimson: 'bg-[#FEE2E2] text-[#991B1B] border-[#FECACA]',
    slate: 'bg-[#EBF0F5] text-[#1E3A5F] border-[#D1DEEB]',
};

export function Badge({ children, tone = 'neutral', className }) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-md border px-2.5 py-0.5 text-xs font-medium tracking-tight',
                TONES[tone] || TONES.neutral,
                className
            )}
        >
            {children}
        </span>
    );
}
