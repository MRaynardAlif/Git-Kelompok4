(function () {
    "use strict";

    let dashboardData = null;
    let selectedCategoryName = null;

    function parseDashboardData() {
        const el = document.getElementById("dashboard-data");
        if (!el) {
            return null;
        }
        try {
            return JSON.parse(el.textContent || "{}");
        } catch (err) {
            console.error("Failed to parse dashboard data:", err);
            return null;
        }
    }

    function renderReadinessBar(percentage) {
        const bar = document.getElementById("sjh-readiness-bar");
        if (!bar) {
            return;
        }
        const clamped = Math.max(0, Math.min(100, Number(percentage) || 0));
        bar.style.width = clamped + "%";
        bar.style.backgroundColor = clamped >= 80 ? "#16a34a" : clamped >= 50 ? "#ca8a04" : "#dc2626";
    }

    function createMeterRow(label, valueText, ratioPercent, colorHex, muted) {
        const row = document.createElement("div");
        row.style.marginBottom = "0.75rem";

        const header = document.createElement("div");
        header.style.display = "flex";
        header.style.justifyContent = "space-between";
        header.style.gap = "0.75rem";
        header.style.fontSize = "0.9rem";
        header.style.marginBottom = "0.25rem";

        const labelSpan = document.createElement("span");
        labelSpan.textContent = label;

        const valSpan = document.createElement("strong");
        valSpan.textContent = valueText;
        valSpan.style.flexShrink = "0";
        if (muted) {
            valSpan.style.color = "#9ca3af";
            valSpan.style.fontWeight = "400";
        }

        header.appendChild(labelSpan);
        header.appendChild(valSpan);

        const track = document.createElement("div");
        track.style.width = "100%";
        track.style.height = "8px";
        track.style.backgroundColor = "#e5e7eb";

        const fill = document.createElement("div");
        const safePct = Math.max(0, Math.min(100, Number(ratioPercent) || 0));
        fill.style.width = safePct + "%";
        fill.style.height = "100%";
        fill.style.backgroundColor = colorHex;

        track.appendChild(fill);
        row.appendChild(header);
        row.appendChild(track);

        return row;
    }

    function renderCategoryChart(categories) {
        const container = document.getElementById("material-category-chart");
        if (!container || !Array.isArray(categories)) {
            return;
        }
        container.innerHTML = "";

        if (categories.length === 0) {
            const emptyMsg = document.createElement("p");
            emptyMsg.className = "subtitle";
            emptyMsg.textContent = "Belum ada bahan baku tercatat.";
            container.appendChild(emptyMsg);
            return;
        }

        const wrap = document.createElement("div");
        wrap.style.display = "flex";
        wrap.style.alignItems = "flex-end";
        wrap.style.gap = "0.75rem";
        wrap.style.height = "180px";
        wrap.style.overflowX = "auto";

        const max = categories.reduce(function (m, c) {
            return Math.max(m, Number(c.total) || 0);
        }, 1);

        categories.forEach(function (cat) {
            const total = Number(cat.total) || 0;
            const isSelected = selectedCategoryName === cat.name;

            const col = document.createElement("div");
            col.style.flex = "1 0 72px";
            col.style.height = "100%";
            col.style.display = "flex";
            col.style.flexDirection = "column";
            col.style.justifyContent = "flex-end";
            col.style.alignItems = "center";
            col.style.gap = "0.4rem";
            col.style.cursor = "pointer";
            col.title = cat.name + ": " + total + " bahan (Halal " + (cat.halal || 0) +
                ", Kedaluwarsa " + (cat.kedaluwarsa || 0) + ", Belum " + (cat.belumSertifikat || 0) + ")";
            col.setAttribute("role", "button");
            col.setAttribute("tabindex", "0");
            col.setAttribute("aria-pressed", isSelected ? "true" : "false");

            const bar = document.createElement("div");
            bar.style.width = "70%";
            bar.style.height = Math.max((total / max) * 100, 4) + "%";
            bar.style.display = "flex";
            bar.style.flexDirection = "column";
            bar.style.justifyContent = "flex-end";
            bar.style.overflow = "hidden";
            bar.style.borderRadius = "4px 4px 0 0";
            bar.style.opacity = selectedCategoryName && !isSelected ? "0.45" : "1";

            [
                { value: cat.halal || 0,           color: "#16a34a" },
                { value: cat.belumSertifikat || 0, color: "#ca8a04" },
                { value: cat.kedaluwarsa || 0,     color: "#dc2626" },
            ].forEach(function (seg) {
                if (seg.value <= 0) {
                    return;
                }
                const segDiv = document.createElement("div");
                segDiv.style.height = (seg.value / total) * 100 + "%";
                segDiv.style.backgroundColor = seg.color;
                bar.appendChild(segDiv);
            });

            const label = document.createElement("span");
            label.style.fontSize = "0.72rem";
            label.style.textAlign = "center";
            label.style.fontWeight = isSelected ? "700" : "400";
            label.textContent = cat.name;

            function toggle() {
                selectedCategoryName = (selectedCategoryName === cat.name) ? null : cat.name;
                renderCategoryChart(dashboardData.categories);
            }

            col.addEventListener("click", toggle);
            col.addEventListener("keydown", function (ev) {
                if (ev.key === "Enter" || ev.key === " ") {
                    ev.preventDefault();
                    toggle();
                }
            });

            col.appendChild(bar);
            col.appendChild(label);
            wrap.appendChild(col);
        });

        container.appendChild(wrap);
    }

    function renderCriterionScores(criteria) {
        const container = document.getElementById("criterion-score-bars");
        if (!container) {
            return;
        }

        container.innerHTML = "";

        if (!Array.isArray(criteria) || criteria.length === 0) {
            const emptyMsg = document.createElement("p");
            emptyMsg.className = "subtitle";
            emptyMsg.textContent = "Skor kriteria SJH belum tersedia.";
            container.appendChild(emptyMsg);
            return;
        }

        criteria.forEach(function (crit) {
            const pct = Number(crit.skorPersen) || 0;
            const answered = Number(crit.answered) || 0;
            const label = (crit.id ? crit.id + ". " : "") + (crit.name || "Kriteria");
            const notStarted = answered === 0;

            if (notStarted) {
                const total = Number(crit.total) || 0;
                const suffix = total > 0 ? " (" + total + " pertanyaan)" : "";
                container.appendChild(
                    createMeterRow(label, "belum diisi" + suffix, 0, "#9ca3af", true)
                );
                return;
            }

            container.appendChild(createMeterRow(label, pct.toFixed(0) + "%", pct, "#2563eb", false));
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        const data = parseDashboardData();
        if (!data) {
            return;
        }

        dashboardData = data;
        renderReadinessBar(data.readinessPercentage);
        renderCategoryChart(data.categories);
        renderCriterionScores(data.criteria);
    });
})();
