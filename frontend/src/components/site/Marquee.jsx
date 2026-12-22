const PHRASES = {
  ar: ["قصّة متقنة", "لحية مشذّبة", "عناية بالتفاصيل", "حجز بلا انتظار", "رام الله", "نابلس"],
  en: ["Considered cuts", "Sculpted beards", "Care for detail", "Booking without the wait", "Ramallah", "Nablus"],
};

export default function Marquee({ locale = "ar" }) {
  const phrases = PHRASES[locale] || PHRASES.ar;

  return (
    <div className="marquee" dir="ltr" aria-hidden="true" style={{ overflowX: "hidden" }}>
      <div className="marquee-track">
        {[0, 1].map((group) => (
          <div className="marquee-group" key={group}>
            {phrases.map((phrase) => (
              <span key={`${group}-${phrase}`}>{phrase}</span>
            ))}
          </div>
        ))}
      </div>
    </div>
  );
}
