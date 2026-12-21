const COLORS = ["#c83824", "#b99643", "#123326", "#e6ecdf", "#ecd9a8"];

export default function Confetti({ count = 18 }) {
  return (
    <div className="confetti" aria-hidden="true">
      {Array.from({ length: count }).map((_, index) => (
        <span
          key={index}
          style={{
            "--x": `${(index * 37) % 100}%`,
            "--d": `${0.9 + (index % 5) * 0.22}s`,
            "--delay": `${(index % 7) * 0.05}s`,
            "--c": COLORS[index % COLORS.length],
            "--r": `${(index % 2 ? 1 : -1) * (120 + index * 14)}deg`,
          }}
        />
      ))}
    </div>
  );
}
