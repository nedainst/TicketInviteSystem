import { cn } from '../../lib/utils';

const baseField =
    'w-full min-h-[44px] rounded-lg border border-[#D8D4CA] bg-white px-3.5 py-2 text-sm text-[#141413] placeholder:text-[#8A877F] transition-colors focus:border-[#0F5132] focus:outline-none focus:ring-3 focus:ring-[#0F5132]/15 disabled:bg-[#F1EFEA] disabled:text-[#78756E]';

export function Field({ label, htmlFor, error, hint, required, children, className }) {
    return (
        <div className={cn('space-y-1.5', className)}>
            {label && (
                <label htmlFor={htmlFor} className="block text-sm font-medium text-[#141413]">
                    {label}
                    {required && <span className="ml-0.5 text-[#B91C1C]">*</span>}
                </label>
            )}
            {children}
            {hint && !error && <p className="text-xs text-[#5C5A55]">{hint}</p>}
            {error && <p className="text-xs font-medium text-[#B91C1C]">{error}</p>}
        </div>
    );
}

export function Input({ className, error, ...props }) {
    return (
        <input
            className={cn(
                baseField,
                error && 'border-[#B91C1C] focus:border-[#B91C1C] focus:ring-[#B91C1C]/15',
                className
            )}
            {...props}
        />
    );
}

export function Textarea({ className, error, rows = 3, ...props }) {
    return (
        <textarea
            rows={rows}
            className={cn(
                baseField,
                'min-h-[96px] py-2.5',
                error && 'border-[#B91C1C] focus:border-[#B91C1C] focus:ring-[#B91C1C]/15',
                className
            )}
            {...props}
        />
    );
}

export function Select({ className, error, children, ...props }) {
    return (
        <select
            className={cn(
                baseField,
                error && 'border-[#B91C1C] focus:border-[#B91C1C] focus:ring-[#B91C1C]/15',
                className
            )}
            {...props}
        >
            {children}
        </select>
    );
}
