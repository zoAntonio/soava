/** Petit dessin montrant la photo attendue : colis avec le mètre, ou colis sur la balance. */
export default function DessinPhoto({ sorte }: { sorte: "metre" | "balance" }) {
  const colis = (y: number) => (
    <g transform={`translate(0 ${y})`} stroke="#8a6239" strokeWidth="2" strokeLinejoin="round">
      <path d="M30 22 44 12h50L80 22Z" fill="#e3bf8f" />
      <path d="M80 22 94 12v32L80 56Z" fill="#b98c58" />
      <path d="M30 22h50v34H30Z" fill="#d3a772" />
      <path d="M50 22h10v12H50Z" fill="#f1ddbd" />
    </g>
  );

  return (
    <svg viewBox="0 0 120 90" aria-hidden className="h-24 w-32 shrink-0 rounded-xl border border-line bg-white">
      {sorte === "metre" ? (
        <>
          {colis(6)}
          {/* ruban à mesurer le long du bas du colis */}
          <path d="M26 66h62v11H26Z" fill="#ffd23f" stroke="#0a192f" strokeWidth="1.5" />
          <path d="M34 66v5M42 66v7M50 66v5M58 66v7M66 66v5M74 66v7M82 66v5" stroke="#0a192f" strokeWidth="1.5" />
          <circle cx="96" cy="71" r="10" fill="#0c7b5a" />
          <circle cx="96" cy="71" r="3" fill="#ffffff" />
        </>
      ) : (
        <>
          {colis(-6)}
          <path d="M22 50h78l-4 10H26Z" fill="#cbd5e1" stroke="#0a192f" strokeWidth="1.5" strokeLinejoin="round" />
          <rect x="30" y="60" width="62" height="22" rx="4" fill="#0a192f" />
          <rect x="42" y="64" width="38" height="14" rx="2" fill="#d1fae5" />
          <text x="61" y="75" textAnchor="middle" fontSize="11" fontWeight="700" fill="#0a192f">5.0 kg</text>
        </>
      )}
    </svg>
  );
}
