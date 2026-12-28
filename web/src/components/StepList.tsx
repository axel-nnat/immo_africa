import type { Ref } from "react";

/** Étapes d'un formulaire en plusieurs écrans ; `current` commence à 1. */
export function StepList({ steps, current, ref }: { steps: readonly string[]; current: number; ref?: Ref<HTMLOListElement> }) {
  return (
    <ol ref={ref} aria-label="Étapes" className="flex flex-wrap gap-x-6 gap-y-2.5">
      {steps.map((label, index) => {
        const number = index + 1;
        return (
          <li
            key={label}
            aria-current={current === number ? "step" : undefined}
            className={`inline-flex items-center gap-2 ${current === number ? "font-bold" : "font-medium text-ink-soft"}`}
          >
            <span
              className={`grid h-[30px] w-[30px] place-items-center rounded-full font-mono text-sm font-semibold ${
                current >= number ? "bg-forest text-white" : "bg-hairline text-[#3d4349]"
              }`}
            >
              {number}
            </span>
            {label}
          </li>
        );
      })}
    </ol>
  );
}
