import Headroom from "headroom.js";

// Entry point for the modern Civique front-end bundle.
// TODO: Port legacy functionality from civique/js/lhs.js into modular TypeScript components.

const deviceSupportsTouch = () => {
	return (
		"ontouchstart" in window ||
		navigator.maxTouchPoints > 0 ||
		// @ts-ignore
		navigator.msMaxTouchPoints > 0
	);
};

const deviceSupportsRgba = () => {
	const el = document.createElement("div");
	el.style.cssText = "background-color:rgba(0,0,0,0.5)";
	return !!el.style.backgroundColor.match(
		/^rgba\((\s*\d+\s*,){3}\s*(0?\.?\d+|1(\.0)?)\s*\)$/
	);
};

const $ = document.querySelectorAll.bind(document);

const toggleClass = (el: Element, className: string) => {
	if (!el.classList.contains(className)) {
		el.classList.add(className);
	} else {
		el.classList.remove(className);
	}
};

// on document ready
document.addEventListener("DOMContentLoaded", () => {
	document.documentElement.classList.remove("no-js");

	const tests = {
		rgba: deviceSupportsRgba,
		touch: deviceSupportsTouch,
	};

	for (const [name, test] of Object.entries(tests)) {
		if (test()) {
			document.documentElement.classList.add(name);
		} else {
			document.documentElement.classList.add(`no-${name}`);
		}
	}

	// remove heights on img;
	$("img").forEach((img) => {
		img.removeAttribute("height");
	});

	// initialize headroom.js on .headroom
	const [header] = $(".headroom");
	const headroom = new Headroom(header, {
		offset: 100,
	});
	headroom.init();

	$(".mobile-menu-toggle").forEach((toggle) => {
		toggle.addEventListener("click", (e) => {
			e.preventDefault();
			let target = toggle.parentElement;

			const dataTarget = toggle.getAttribute("data-target");
			if (dataTarget) {
				target = document.querySelector(dataTarget);
			}

			if (target) {
				toggleClass(target, "active");
			}
		});
	});

	const hover = window.matchMedia("(hover: hover) and (pointer: fine)");
	const desktopMenu = window.matchMedia("(min-width: 641px)");
	$<HTMLElement>(".main-header nav[data-submenu-label]").forEach((nav) => {
		const label = nav.getAttribute("data-submenu-label");
		if (!label) return;

		const disclosures: Array<() => void> = [];
		nav.querySelectorAll<HTMLUListElement>(
			"li > ul:is(.sub-menu, .children)"
		).forEach((submenu, index) => {
			const item = submenu.parentElement;
			const link = item?.querySelector(":scope > a");
			if (!item || !link) return;

			const button = document.createElement("button");
			button.type = "button";
			button.className = "submenu-toggle";
			submenu.id ||= `civique-submenu-${index + 1}`;
			button.setAttribute("aria-controls", submenu.id);
			button.setAttribute(
				"aria-label",
				label.replace("%s", () => link.textContent?.trim() ?? "")
			);
			link.after(button);
			item.classList.add("has-submenu");

			let pinned = false;
			const setExpanded = (expanded: boolean) => {
				submenu.classList.remove("submenu-flyout-left");
				item.classList.toggle("submenu-open", expanded);
				if (
					expanded &&
					desktopMenu.matches &&
					item.parentElement !== nav.firstElementChild
				) {
					const bounds = submenu.getBoundingClientRect();
					const viewportWidth = document.documentElement.clientWidth;
					if (
						bounds.right > viewportWidth &&
						item.getBoundingClientRect().left >
							viewportWidth - bounds.left
					) {
						submenu.classList.add("submenu-flyout-left");
					}
				}
				button.setAttribute("aria-expanded", String(expanded));
			};
			const close = () => {
				pinned = false;
				setExpanded(false);
			};
			close();
			disclosures.push(close);

			button.addEventListener("click", () => {
				pinned = button.getAttribute("aria-expanded") === "false";
				setExpanded(pinned);
			});
			item.addEventListener("pointerenter", (event) => {
				if (hover.matches && event.pointerType === "mouse")
					setExpanded(true);
			});
			item.addEventListener("pointerleave", (event) => {
				if (
					event.pointerType === "mouse" &&
					!pinned &&
					!submenu.contains(document.activeElement)
				)
					close();
			});
			item.addEventListener("focusout", (event) => {
				if (
					!(event.relatedTarget instanceof Node) ||
					!item.contains(event.relatedTarget)
				)
					close();
			});
			item.addEventListener("keydown", (event) => {
				if (
					event.key !== "Escape" ||
					!item.classList.contains("submenu-open")
				)
					return;
				event.stopPropagation();
				button.focus();
				close();
			});
		});

		document.addEventListener("click", (event) => {
			if (event.target instanceof Node && !nav.contains(event.target)) {
				disclosures.forEach((close) => close());
			}
		});
	});
});
