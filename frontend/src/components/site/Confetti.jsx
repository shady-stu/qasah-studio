const COLORS = ["#c83824", "#b99643", "#123326", "#e6ecdf", "#ecd9a8"];

export default function Confetti({ count = 12 }) {
  return (
    <div className="confetti" aria-hidden="true" style={{ willChange: "transform, opacity" }}>
      {Array.from({ length: count }).map((_, index) => (
        <span
          key={index}
          style={{
            "--x": `${(index * 37) % 100}%`,
            "--d": `${0.7 + (index % 4) * 0.18}s`,
            "--delay": `${(index % 5) * 0.04}s`,
            "--c": COLORS[index % COLORS.length],
            "--r": `${(index % 2 ? 1 : -1) * (90 + index * 10)}deg`,
          }}
        />
      ))}
    </div>
  );
}
