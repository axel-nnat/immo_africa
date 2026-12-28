import { formatFcfa } from "@/lib/format";

/** Lignes « libellé, montant », avec un total mis en avant. */
export function AmountList({ lines, total }: { lines: (readonly [string, number | string])[]; total?: readonly [string, number] }) {
  return (
    <dl className="flex flex-col gap-2.5 text-[15px]">
      {lines.map(([label, amount]) => (
        <div key={label} className="flex justify-between gap-3">
          <dt className="text-ink-soft">{label}</dt>
          <dd className="whitespace-nowrap text-right font-mono font-semibold">{typeof amount === "number" ? formatFcfa(amount) : amount}</dd>
        </div>
      ))}
      {total && (
        <div className="flex justify-between gap-3 border-t border-hairline pt-3 text-base">
          <dt className="font-semibold">{total[0]}</dt>
          <dd className="font-mono font-semibold">{formatFcfa(total[1])}</dd>
        </div>
      )}
    </dl>
  );
}
