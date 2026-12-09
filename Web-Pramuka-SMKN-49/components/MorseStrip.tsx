// Elemen khas: kata "PRAMUKA" ditulis dalam sandi Morse sebagai hiasan hero.
const MORSE: Record<string, string> = { P: ".--.", R: ".-.", A: ".-", M: "--", U: "..-", K: "-.-" };

export default function MorseStrip({ word = "PRAMUKA" }: { word?: string }) {
  return (
    <div role="img" aria-label={`${word} dalam sandi Morse`} className="flex flex-wrap items-center gap-x-6 gap-y-4">
      {word.split("").map((ch, i) => (
        <div key={i} className="flex flex-col items-center gap-2">
          <div className="flex h-5 items-center gap-1.5">
            {MORSE[ch].split("").map((s, j) => (
              <span key={j} className={`block h-3 rounded-full bg-ink ${s === "." ? "w-3" : "w-9"}`} />
            ))}
          </div>
          <span className="text-xs font-semibold text-ink-soft">{ch}</span>
        </div>
      ))}
    </div>
  );
}
