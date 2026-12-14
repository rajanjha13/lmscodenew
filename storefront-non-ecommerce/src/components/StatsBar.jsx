const StatsBar = ({ achievements }) => {
  const rows = [
    { val: achievements?.toppers_val, label: achievements?.toppers_label },
    { val: achievements?.students_val, label: achievements?.students_label },
    { val: achievements?.years_val, label: achievements?.years_label },
  ].filter((r) => r.val && r.label);

  if (rows.length === 0) return null;

  return (
    <section className="w-full py-6 md:py-8">
      <div className="mx-auto max-w-5xl px-4">
        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-5">
          {rows.map((r, i) => (
            <div
              key={i}
              className="rounded-2xl border border-slate-200/80 bg-white px-5 py-5 text-center shadow-xs"
            >
              <strong className="block text-2xl sm:text-3xl font-extrabold text-blue-700 tracking-tight">
                {r.val}
              </strong>
              <span className="mt-1 block text-xs sm:text-sm font-medium text-slate-600">
                {r.label}
              </span>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
};

export default StatsBar;
