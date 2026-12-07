const nodes = document.querySelectorAll(".org-node");

nodes.forEach(node => {
    const descBox = node.querySelector(".org-desc");
    descBox.textContent = node.dataset.desc;
});


nodes.forEach((node, index) => {
    setTimeout(() => {
        node.classList.add("show");
    }, index * 150);
});


nodes.forEach(node => {
    const card = node.querySelector(".org-card");

    card.addEventListener("click", () => {
        const isOpen = node.classList.contains("open");

        nodes.forEach(n => n.classList.remove("open"));

        if (!isOpen) {
            node.classList.add("open");
        }
    });
});
