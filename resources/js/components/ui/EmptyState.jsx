export function EmptyState({ icon: Icon, title, description, action }) {
    return (
        <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-[#D8D4CA] bg-[#FAF9F7] px-6 py-12 text-center">
            {Icon && (
                <div className="mb-3 flex h-12 w-12 items-center justify-center rounded-xl border border-[#E6E3DC] bg-white text-[#5C5A55]">
                    <Icon size={24} weight="duotone" />
                </div>
            )}
            <h3 className="text-sm font-semibold text-[#141413]">{title}</h3>
            {description && <p className="mt-1 max-w-sm text-sm text-[#5C5A55]">{description}</p>}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}
