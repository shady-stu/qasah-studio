import { describe, expect, it } from "vitest";
import { render, screen } from "@testing-library/react";
import Markdown from "@/components/ui/Markdown";

describe("Markdown", () => {
  it("renders headings, emphasis, links and lists", () => {
    render(
      <Markdown
        source={"## Heading\n\n**Bold** and *calm* with a [link](/services).\n\n- one\n- two"}
      />
    );

    expect(screen.getByRole("heading", { level: 2, name: "Heading" })).toBeInTheDocument();
    expect(screen.getByText("Bold").tagName).toBe("STRONG");
    expect(screen.getByText("calm").tagName).toBe("EM");
    expect(screen.getByRole("link", { name: "link" })).toHaveAttribute("href", "/services");
    expect(screen.getAllByRole("listitem")).toHaveLength(2);
  });

  it("opens external links safely", () => {
    render(<Markdown source={"[Instagram](https://example.com/qasah)"} />);
    const link = screen.getByRole("link", { name: "Instagram" });
    expect(link).toHaveAttribute("target", "_blank");
    expect(link).toHaveAttribute("rel", "noopener noreferrer");
  });

  it("never injects raw HTML", () => {
    const { container } = render(
      <Markdown source={"<script>alert('x')</script>\n\nSafe *text*"} />
    );
    expect(container.querySelector("script")).toBeNull();
    expect(screen.getByText(/Safe/)).toBeInTheDocument();
  });

  it("renders an empty body without crashing", () => {
    const { container } = render(<Markdown source="" />);
    expect(container).toBeEmptyDOMElement();
  });
});
