const cart = [];
const $ = id => document.getElementById(id);

const MAX_POR_PRODUTO = 99; 

const cartButton = $("cartButton");
const cartSidebar = $("cartSidebar");
const cartOverlay = $("cartOverlay");
const cartClose = $("cartClose");
const cartItems = $("cartItems");
const cartCount = $("cartCount");
const cartItemsLabel = $("cartItemsLabel");
const cartTotal = $("cartTotal");
const clearCartButton = $("clearCart");
const checkoutButton = $("checkoutButton");
const cartToast = $("cartToast");

function formatPrice(value) {
    return value.toLocaleString("pt-BR", { style: "currency", currency: "BRL" });
}

function quantityTotal() {
    return cart.reduce((sum, item) => sum + item.quantity, 0);
}

function showToast(message) {
    cartToast.textContent = message;
    cartToast.classList.add("show");
    clearTimeout(window.toastTimer);
    window.toastTimer = setTimeout(() => cartToast.classList.remove("show"), 2200);
}

function openCart() {
    cartSidebar.classList.add("open");
    cartOverlay.classList.add("show");
    cartSidebar.setAttribute("aria-hidden", "false");
    document.body.classList.add("cart-open");
}

function closeCart() {
    cartSidebar.classList.remove("open");
    cartOverlay.classList.remove("show");
    cartSidebar.setAttribute("aria-hidden", "true");
    document.body.classList.remove("cart-open");
}

function addToCart(id, name, price, image) {
    const item = cart.find(product => product.id === id);
    if (item) {
        if (item.quantity >= MAX_POR_PRODUTO) {
            showToast(`Limite de ${MAX_POR_PRODUTO} unidades por produto.`);
            return;
        }
        item.quantity++;
    } else {
        cart.push({ id, name, price, image, quantity: 1 });
    }
    renderCart();
    showToast(`${name} foi adicionado ao carrinho!`);
}

function changeQuantity(id, amount) {
    const item = cart.find(product => product.id === id);
    if (!item) return;
    item.quantity = Math.min(item.quantity + amount, MAX_POR_PRODUTO);
    if (item.quantity <= 0) {
        removeFromCart(id);
        return;
    }
    renderCart();
}

function removeFromCart(id) {
    const index = cart.findIndex(product => product.id === id);
    if (index === -1) return;
    cart.splice(index, 1);
    renderCart();
    showToast("Produto removido do carrinho.");
}

function clearCart() {
    if (!cart.length) return;
    cart.length = 0;
    renderCart();
    showToast("Carrinho limpo.");
}


function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
}


function imagemSegura(caminho) {
    return /^[\w\-./]+$/.test(caminho) && !caminho.includes("..") && !caminho.startsWith("/") ? caminho : "";
}

function criarBotao(classe, texto, acao, id) {
    const botao = el("button", classe, texto);
    botao.type = "button";
    botao.dataset.action = acao;
    botao.dataset.id = String(id);
    return botao;
}

function criarItemCarrinho(item) {
    const linha = el("div", "cart-item");

    const imagem = el("img");
    const origem = imagemSegura(item.image);
    if (origem) imagem.src = origem;
    imagem.alt = item.name;

    const info = el("div", "cart-item-info");
    info.appendChild(el("h3", "", item.name));
    info.appendChild(el("span", "cart-item-price", formatPrice(item.price)));

    const controles = el("div", "quantity-controls");
    controles.appendChild(criarBotao("quantity-btn", "−", "decrease", item.id));
    controles.appendChild(el("span", "", String(item.quantity)));
    controles.appendChild(criarBotao("quantity-btn", "+", "increase", item.id));
    info.appendChild(controles);

    const remover = criarBotao("remove-item", "🗑️", "remove", item.id);
    remover.setAttribute("aria-label", "Remover " + item.name);

    linha.append(imagem, info, remover);
    return linha;
}

function criarCarrinhoVazio() {
    const vazio = el("div", "empty-cart");
    vazio.appendChild(el("div", "empty-cart-icon", "🛒"));
    vazio.appendChild(el("h3", "", "Seu carrinho está vazio"));
    vazio.appendChild(el("p", "", "Adicione algum produto para começar sua compra."));
    return vazio;
}

function renderCart() {
    const quantity = quantityTotal();
    cartCount.textContent = quantity;
    cartCount.classList.toggle("visible", quantity > 0);
    cartItemsLabel.textContent = quantity === 1 ? "1 item" : `${quantity} itens`;

    // Este total é só para exibição; o valor cobrado no Pix é recalculado no servidor.
    const total = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
    cartTotal.textContent = formatPrice(total);

    clearCartButton.disabled = cart.length === 0;
    checkoutButton.disabled = cart.length === 0;

    cartItems.textContent = "";

    if (!cart.length) {
        cartItems.appendChild(criarCarrinhoVazio());
        return;
    }

    cart.forEach(item => cartItems.appendChild(criarItemCarrinho(item)));
}

document.querySelectorAll(".add-to-cart").forEach(button => {
    button.addEventListener("click", event => {
        event.preventDefault();
        const id = Number(button.dataset.id);
        const price = Number(button.dataset.price);
        if (!Number.isInteger(id) || id < 1 || !Number.isFinite(price)) return;
        addToCart(id, button.dataset.name, price, button.dataset.image);
    });
});

cartButton.addEventListener("click", openCart);
cartClose.addEventListener("click", closeCart);
cartOverlay.addEventListener("click", closeCart);
clearCartButton.addEventListener("click", clearCart);

cartItems.addEventListener("click", event => {
    const button = event.target.closest("button[data-action]");
    if (!button) return;
    const id = Number(button.dataset.id);
    if (button.dataset.action === "increase") changeQuantity(id, 1);
    if (button.dataset.action === "decrease") changeQuantity(id, -1);
    if (button.dataset.action === "remove") removeFromCart(id);
});


checkoutButton.addEventListener("click", async () => {
    if (!cart.length) return;

    checkoutButton.disabled = true;
    try {
        const resposta = await fetch("pix.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            credentials: "same-origin",
            body: JSON.stringify({
                itens: cart.map(item => ({ id: item.id, quantidade: item.quantity }))
            })
        });

        let dados = null;
        try {
            dados = await resposta.json();
        } catch (erro) {
            dados = null;
        }

        if (!resposta.ok || !dados || !dados.payload) {
            throw new Error((dados && dados.erro) || "Não foi possível gerar o Pix agora. Tente novamente.");
        }

        abrirModalPix(Number(dados.valor), dados.payload);
    } catch (erro) {
        showToast(erro.message || "Não foi possível gerar o Pix agora.");
    } finally {
        checkoutButton.disabled = cart.length === 0;
    }
});

document.addEventListener("keydown", event => {
    if (event.key === "Escape") {
        closeCart();
        fecharModalPix();
    }
});

renderCart();



function gerarQRCodePix(payload) {
    // Esse código remove o QR anterior para não duplicar o QR //
    const container = document.getElementById("qrcodePix");
    container.textContent = "";

    new QRCode(container, {
        text: payload,
        width: 220,
        height: 220,
        colorDark: "#000000",
        colorLight: "#ffffff"
    });
}

const pixOverlay = $("pixOverlay");
const pixClose = $("pixClose");
const pixValor = $("pixValor");
const pixCodigo = $("pixCodigo");
const pixCopiar = $("pixCopiar");

function abrirModalPix(valorTotal, payload) {
    pixCodigo.value = payload;                       
    pixValor.textContent = formatPrice(valorTotal);  
    pixOverlay.classList.add("show");                
    gerarQRCodePix(payload);                         
}

function fecharModalPix() {
    pixOverlay.classList.remove("show");
}

pixClose.addEventListener("click", fecharModalPix);
pixOverlay.addEventListener("click", event => {
    if (event.target === pixOverlay) fecharModalPix();
});



let copiadoTimer;

async function copiarCodigoPix() {
    const texto = pixCodigo.value;
    let ok = false;

    try {
        if (navigator.clipboard && window.isSecureContext) {
            
            await navigator.clipboard.writeText(texto);
            ok = true;
        } else {
            
            pixCodigo.focus();
            pixCodigo.select();
            pixCodigo.setSelectionRange(0, texto.length);
            ok = document.execCommand("copy");
        }
    } catch (erro) {
        ok = false;
    }

    pixCopiar.textContent = ok ? "Copiado! ✔" : "Segure no código para copiar";
    clearTimeout(copiadoTimer);
    copiadoTimer = setTimeout(() => {
        pixCopiar.textContent = "Copiar código Pix";
    }, 2500);
}

pixCopiar.addEventListener("click", copiarCodigoPix);
pixCodigo.addEventListener("focus", () => pixCodigo.select());
