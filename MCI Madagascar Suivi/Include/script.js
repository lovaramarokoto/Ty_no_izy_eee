const allSideMenu = document.querySelectorAll('#sidebar .side-menu.top li a');

allSideMenu.forEach(item=> {
	const li = item.parentElement;

	item.addEventListener('click', function () {
		allSideMenu.forEach(i=> {
			i.parentElement.classList.remove('active');
		})
		li.classList.add('active');
	})
});




// TOGGLE SIDEBAR
const menuBar = document.querySelector('#content nav .bx.bx-menu');
const sidebar = document.getElementById('sidebar');

menuBar.addEventListener('click', function () {
	sidebar.classList.toggle('hide');
})







const searchButton = document.querySelector('#content nav form .form-input button');
const searchButtonIcon = document.querySelector('#content nav form .form-input button .bx');
const searchForm = document.querySelector('#content nav form');

searchButton.addEventListener('click', function (e) {
	if(window.innerWidth < 576) {
		e.preventDefault();
		searchForm.classList.toggle('show');
		if(searchForm.classList.contains('show')) {
			searchButtonIcon.classList.replace('bx-search', 'bx-x');
		} else {
			searchButtonIcon.classList.replace('bx-x', 'bx-search');
		}
	}
})





if(window.innerWidth < 768) {
	sidebar.classList.add('hide');
} else if(window.innerWidth > 576) {
	searchButtonIcon.classList.replace('bx-x', 'bx-search');
	searchForm.classList.remove('show');
}


window.addEventListener('resize', function () {
	if(this.innerWidth > 576) {
		searchButtonIcon.classList.replace('bx-x', 'bx-search');
		searchForm.classList.remove('show');
	}
})



const switchMode = document.getElementById('switch-mode');

switchMode.addEventListener('change', function () {
	if(this.checked) {
		document.body.classList.add('dark');
	} else {
		document.body.classList.remove('dark');
	}
})




// dashboard


document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.getElementById("sidebar");
    const menuBar = document.querySelector("#content nav .bx-menu");

    // 1. Ouvrir / réduire la barre latérale
    if (sidebar && menuBar) {
        menuBar.addEventListener("click", function () {
            sidebar.classList.toggle("hide");

            if (sidebar.classList.contains("hide")) {
                const slaMenu = sidebar.querySelector(".sla-menu");
                const slaToggle = sidebar.querySelector(".sla-toggle");

                if (slaMenu) slaMenu.classList.remove("open");
                if (slaToggle) slaToggle.setAttribute("aria-expanded", "false");
            }
        });

        if (window.innerWidth < 768) {
            sidebar.classList.add("hide");
        }
    }

    // 2. Navigation active
    document.querySelectorAll("#sidebar .side-menu.top > li > a")
        .forEach(function (link) {
            link.addEventListener("click", function (event) {
                if (link.getAttribute("href") === "#") {
                    event.preventDefault();
                }

                const parent = link.parentElement;

                if (parent.classList.contains("sla-menu")) return;

                document.querySelectorAll("#sidebar .side-menu.top > li")
                    .forEach(function (item) {
                        item.classList.remove("active");
                    });

                parent.classList.add("active");
            });
        });

    // 3. Menu SLA
    // const slaMenu = document.querySelector("#sidebar .sla-menu");
    // const slaToggle = document.querySelector("#sidebar .sla-toggle");

    // if (slaMenu && slaToggle) {
    //     slaToggle.addEventListener("click", function (event) {
    //         event.preventDefault();
    //         if (sidebar && sidebar.classList.contains("hide")) return;

    //         const isOpen = slaMenu.classList.toggle("open");
    //         slaToggle.setAttribute("aria-expanded", String(isOpen));
    //     });

    //     document.querySelectorAll("#sidebar .sla-options a")
    //         .forEach(function (link) {
    //             link.addEventListener("click", function (event) {
    //                 event.preventDefault();

    //                 document.querySelectorAll("#sidebar .sla-options a")
    //                     .forEach(function (item) {
    //                         item.classList.remove("active");
    //                     });

    //                 link.classList.add("active");
    //                 slaMenu.classList.remove("open");
    //                 slaToggle.setAttribute("aria-expanded", "false");

    //                 console.log("Service sélectionné :", link.dataset.value);
    //             });
    //         });
    // }
    

    //



    // 4. Données de démonstration
    const data = {
        2023: [920, 610, 1750, 520, 790, 1320, 430],
        2024: [1050, 720, 1980, 610, 910, 1540, 510],
        2025: [1170, 790, 2210, 680, 1010, 1760, 590],
        2026: [1248, 864, 2416, 736, 1085, 1932, 658]
    };

    const services = [
        "Réception",
        "Médecin conseil",
        "Chargé(e) de sinistre",
        "Production",
        "Gestion de portefeuille",
        "Médical / Prestations",
        "Comptabilité"
    ];

    const colors = [
        "#2878d0", "#0d9488", "#7c5ce0", "#d98b27",
        "#1689bd", "#d05c87", "#39845a"
    ];

    const yearSelect = document.getElementById("chartYear");
    const typeSelect = document.getElementById("chartType");
    const canvas = document.getElementById("productivityChart");
    const totalElement = document.getElementById("totalActivities");
    const periodLabel = document.getElementById("periodLabel");
    const numberFormat = new Intl.NumberFormat("fr-FR");

    let chart = null;

    function updateChart() {
        if (!canvas || typeof Chart === "undefined" ||
            !yearSelect || !typeSelect) return;

        const year = yearSelect.value;
        const type = typeSelect.value;
        const years = year === "all" ? Object.keys(data) : [year];

        let labels;
        let datasets;

        if (year === "all") {
            labels = years;
            datasets = services.map(function (service, index) {
                return {
                    label: service,
                    data: years.map(y => data[y][index]),
                    backgroundColor: colors[index],
                    borderColor: colors[index],
                    borderWidth: 2,
                    borderRadius: type === "bar" ? 5 : 0,
                    tension: 0.35,
                    fill: false
                };
            });
        } else {
            labels = services;
            datasets = [{
                label: "Activité en " + year,
                data: data[year],
                backgroundColor: colors,
                borderColor: colors,
                borderWidth: 2,
                borderRadius: type === "bar" ? 5 : 0,
                tension: 0.35,
                fill: false
            }];
        }

        const total = datasets.reduce((sum, dataset) => {
            return sum + dataset.data.reduce((a, b) => a + b, 0);
        }, 0);

        if (totalElement) totalElement.textContent = numberFormat.format(total);

        if (periodLabel) {
            periodLabel.textContent = year === "all"
                ? "Cumul des années 2023 à 2026"
                : "Activités enregistrées en " + year;
        }

        if (chart) chart.destroy();

        chart = new Chart(canvas, {
            type: type,
            data: { labels: labels, datasets: datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: "bottom",
                        labels: { usePointStyle: true, padding: 16 }
                    }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }

    if (yearSelect) yearSelect.addEventListener("change", updateChart);
    if (typeSelect) typeSelect.addEventListener("change", updateChart);

    updateChart();
});

