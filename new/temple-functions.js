// JavaScript functions for temple interactions
function openHanumanGarhiDetails() {
  // Hide main page and show Hanuman Garhi details
  document.getElementById("mainPage").style.display = "none"
  document.getElementById("hanumanGarhiDetailsPage").style.display = "block"
}

function openSatyanarayanKathaDetails() {
  // Hide main page and show Satyanarayan Katha details
  document.getElementById("mainPage").style.display = "none"
  document.getElementById("satyanarayanKathaDetailsPage").style.display = "block"
}

function addToCart(pujaType, price) {
  // Add selected puja to cart
  const cartItem = {
    type: pujaType,
    price: price,
    temple: pujaType.includes("hanuman") ? "Hanuman Garhi Mandir" : "Satyanarayan Katha Puja",
  }

  // Store in localStorage or session
  const cart = JSON.parse(localStorage.getItem("pujaCart") || "[]")
  cart.push(cartItem)
  localStorage.setItem("pujaCart", JSON.stringify(cart))

  // Redirect to cart page
  showCartPage()
}

function showCartPage() {
  // Hide all other pages and show cart
  document.getElementById("hanumanGarhiDetailsPage").style.display = "none"
  document.getElementById("satyanarayanKathaDetailsPage").style.display = "none"
  document.getElementById("cartPage").style.display = "block"

  // Load cart items
  loadCartItems()
}

function loadCartItems() {
  const cart = JSON.parse(localStorage.getItem("pujaCart") || "[]")
  const cartContainer = document.getElementById("cartItems")
  let total = 0

  cartContainer.innerHTML = ""

  cart.forEach((item, index) => {
    total += item.price
    cartContainer.innerHTML += `
            <div class="cart-item">
                <img src="/placeholder.svg?height=80&width=80" alt="${item.temple}" class="cart-item-img">
                <div class="cart-item-details">
                    <h4>${item.temple}</h4>
                    <p>${item.type}</p>
                    <span class="price">₹${item.price}</span>
                </div>
                <button onclick="removeFromCart(${index})" class="remove-btn">Remove</button>
            </div>
        `
  })

  document.getElementById("totalAmount").textContent = `₹${total}`
}

function removeFromCart(index) {
  const cart = JSON.parse(localStorage.getItem("pujaCart") || "[]")
  cart.splice(index, 1)
  localStorage.setItem("pujaCart", JSON.stringify(cart))
  loadCartItems()
}

function proceedToPay() {
  // Show payment form
  document.getElementById("cartPage").style.display = "none"
  document.getElementById("paymentForm").style.display = "block"
}
