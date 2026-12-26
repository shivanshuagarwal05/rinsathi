function updateCustomerCount() {
  fetch("cus-count.php")
    .then((response) => response.text())
    .then((data) => {
      document.getElementById("customerCount").textContent = data;
    })
    .catch((error) => {
      console.error("Error fetching customer count:", error);
    });
}

window.onload = function () {
  updateCustomerCount();
};
