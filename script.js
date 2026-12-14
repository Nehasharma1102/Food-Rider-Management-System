/* ==========================================
   FOOD DELIVERY RIDER MANAGEMENT SYSTEM
   PHP + MYSQL DATABASE CONNECTED JAVASCRIPT
========================================== */

const API = "backend/";

// DATABASE ARRAYS
let db = {
    customers: [],
    restaurants: [],
    menu: [],
    riders: [],
    orders: [],
    deliveries: [],
    payments: [],
    earnings: [],
    dashboard: {}
};

// TABLE COLUMNS
const columns = {
    customers: ["Customer ID", "Customer Name", "Phone", "Address"],

    restaurants: ["Restaurant ID", "Restaurant Name", "Phone", "Address"],

    menu: ["Item ID", "Restaurant", "Item Name", "Price"],

    riders: [
        "Rider ID",
        "Rider Name",
        "Phone",
        "Vehicle",
        "Vehicle Number",
        "Status"
    ],

    orders: [
        "Order ID",
        "Customer",
        "Restaurant",
        "Total Amount",
        "Order Status",
        "Order Date",
        "Action"
    ],

    deliveries: [
        "Delivery ID",
        "Rider",
        "Order",
        "Assigned At",
        "Picked Up At",
        "Delivered At",
        "Delivery Fee",
        "Status",
        "Update Status"
    ],

    payments: [
        "Payment ID",
        "Order",
        "Amount",
        "Method",
        "Payment Status"
    ]
};


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function money(amount) {
    return "₹" + Number(amount || 0).toFixed(2);
}

function formatDate() {
    return new Date().toLocaleDateString("en-IN");
}

function formatTime() {
    return new Date().toLocaleTimeString("en-IN", {
        hour: "2-digit",
        minute: "2-digit"
    });
}

function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, char => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;"
    })[char]);
}

function tag(value) {
    const status = String(value || "").toLowerCase();

    return `
        <span class="tag ${status}">
            ${escapeHTML(String(value || "").replaceAll("_", " "))}
        </span>
    `;
}

function getOrder(id) {
    return db.orders.find(order => Number(order[0]) === Number(id));
}

function getRider(id) {
    return db.riders.find(rider => Number(rider[0]) === Number(id));
}

function getCustomer(id) {
    return db.customers.find(customer => Number(customer[0]) === Number(id));
}

function getRestaurant(id) {
    return db.restaurants.find(restaurant => Number(restaurant[0]) === Number(id));
}


// ==========================================
// API HELPER
// ==========================================

async function apiRequest(endpoint, method = "GET", data = null) {

    const options = {
        method: method,
        headers: {
            "Content-Type": "application/json"
        }
    };

    if (data !== null) {
        options.body = JSON.stringify(data);
    }

    const response = await fetch(API + endpoint, options);

    const result = await response.json();

    if (!response.ok || result.error) {
        throw new Error(result.error || "Something went wrong");
    }

    return result;
}


// ==========================================
// LOAD ALL DATABASE DATA
// ==========================================

async function loadAllData() {

    try {

        const results = await Promise.all([
            apiRequest("customers.php"),
            apiRequest("restaurants.php"),
            apiRequest("menu.php"),
            apiRequest("riders.php"),
            apiRequest("orders.php"),
            apiRequest("assignments.php"),
            apiRequest("deliveries.php"),
            apiRequest("payments.php"),
            apiRequest("earnings.php"),
            apiRequest("dashboard.php")
        ]);

        // CUSTOMERS
        db.customers = results[0].map(c => [
            Number(c.customer_id),
            c.name,
            c.phone,
            c.address
        ]);

        // RESTAURANTS
        db.restaurants = results[1].map(r => [
            Number(r.restaurant_id),
            r.name,
            r.phone,
            r.address
        ]);

        // MENU
        db.menu = results[2].map(m => [
            Number(m.item_id),
            m.restaurant_name,
            m.item_name,
            m.price
        ]);

        // RIDERS
        db.riders = results[3].map(r => [
            Number(r.rider_id),
            r.name,
            r.phone,
            r.vehicle,
            r.vehicle_number,
            r.status
        ]);

        // ORDERS
        db.orders = results[4].map(o => [
            Number(o.order_id),
            o.customer_name,
            o.restaurant_name,
            Number(o.total_amount),
            o.status,
            o.order_date,
            Number(o.customer_id),
            Number(o.restaurant_id)
        ]);

        // DELIVERIES
        db.deliveries = results[6].map(d => [
            Number(d.delivery_id),
            d.rider_name,
            "Order #" + d.order_id,
            d.assigned_at || "—",
            d.picked_at || "—",
            d.delivered_at || "—",
            Number(d.delivery_fee),
            d.status,
            Number(d.rider_id),
            Number(d.order_id)
        ]);

        // PAYMENTS
        db.payments = results[7].map(p => [
            Number(p.payment_id),
            "Order #" + p.order_id,
            Number(p.amount),
            p.payment_method,
            p.payment_status
        ]);

        db.earnings = results[8];
        db.dashboard = results[9];

        refreshAll();

        console.log("MySQL Database Connected Successfully!");

    } catch (error) {

        console.error("Database Error:", error);

        alert(
            "Unable to connect to database. Please check XAMPP and PHP APIs."
        );
    }
}


// ==========================================
// NAVIGATION
// ==========================================

function showPage(page) {

    document.querySelectorAll(".page").forEach(section => {

        section.classList.toggle(
            "active",
            section.id === page
        );

    });

    document.querySelectorAll(".nav button").forEach(button => {

        button.classList.toggle(
            "active",
            button.dataset.page === page
        );

    });

    const titles = {
        dashboard: "Dashboard Overview",
        customers: "Customers",
        restaurants: "Restaurants",
        menu: "Menu Items",
        riders: "Riders",
        orders: "Orders",
        assignment: "Order Assignment",
        deliveries: "Deliveries",
        earnings: "Rider Earnings",
        payments: "Payments"
    };

    document.getElementById("heading").textContent =
        titles[page] || "Dashboard";

    document.getElementById("crumb").textContent =
        titles[page] || "Dashboard";

    if (page === "dashboard") renderDashboard();

    if (page === "assignment") renderAssignment();

    if (page === "earnings") renderEarnings();

    if (columns[page]) renderTable(page);

}

document.getElementById("nav").addEventListener("click", function(event) {

    const button = event.target.closest("button[data-page]");

    if (button) {
        showPage(button.dataset.page);
    }

});


// ==========================================
// GENERAL TABLE RENDERING
// ==========================================

function renderTable(key, search = "") {

    const element = document.getElementById("table-" + key);

    if (!element) return;

    let rows = db[key] || [];

    rows = rows.filter(row =>
        row.join(" ").toLowerCase().includes(search.toLowerCase())
    );

    if (!rows.length) {

        element.innerHTML =
            `<div class="empty">No matching records found.</div>`;

        return;
    }

    let html = `<table><thead><tr>`;

    columns[key].forEach(column => {
        html += `<th>${column}</th>`;
    });

    html += `</tr></thead><tbody>`;

    rows.forEach(row => {

        html += "<tr>";

        row.forEach((value, index) => {

            if (
                (key === "riders" && index === 5) ||
                (key === "orders" && index === 4) ||
                (key === "deliveries" && index === 7) ||
                (key === "payments" && index === 4)
            ) {

                html += `<td>${tag(value)}</td>`;

            } else if (
                key === "orders" && index === 3 ||
                key === "deliveries" && index === 6 ||
                key === "payments" && index === 2
            ) {

                html += `<td>${money(value)}</td>`;

            } else if (
                key === "orders" && index >= 6 ||
                key === "deliveries" && index >= 8
            ) {

                // Internal IDs are not displayed.

            } else {

                html += `<td>${escapeHTML(value)}</td>`;

            }

        });

        if (key === "orders") {

            html += `
                <td>
                    ${row[4] === "PLACED"
                        ? `<button class="btn" onclick="quickAssign(${row[0]})">
                            Assign Rider
                           </button>`
                        : `<span class="note">—</span>`
                    }
                </td>
            `;

        }

        if (key === "deliveries") {

            html += `
                <td>
                    <select onchange="updateDeliveryStatus(${row[0]},this.value)"
                        ${row[7] === "DELIVERED" || row[7] === "CANCELLED" ? "disabled" : ""}>

                        <option value="">Update Status</option>
                        <option value="PICKED_UP">Picked Up</option>
                        <option value="OUT_FOR_DELIVERY">Out for Delivery</option>
                        <option value="DELIVERED">Delivered</option>

                    </select>
                </td>
            `;

        }

        html += "</tr>";

    });

    html += "</tbody></table>";

    element.innerHTML = html;

}


// ==========================================
// DASHBOARD
// ==========================================

function renderDashboard() {

    const data = db.dashboard || {};

    const cards = [

        ["Total Customers", data.total_customers || 0, "👥"],

        ["Total Restaurants", data.total_restaurants || 0, "🍴"],

        ["Total Riders", data.total_riders || 0, "🛵"],

        ["Total Orders", data.total_orders || 0, "📦"],

        ["Pending Orders", data.pending_orders || 0, "📋"],

        ["Completed Deliveries", data.completed_deliveries || 0, "✓"],

        ["Total Revenue", money(data.total_revenue), "₹"],

        ["Rider Earnings", money(data.total_rider_earnings), "💰"]

    ];

    document.getElementById("summary").innerHTML =
        cards.map(card => `

            <div class="card">

                <div class="card-top">
                    <span>${card[0]}</span>
                    <span class="card-icon">${card[2]}</span>
                </div>

                <div class="number">${card[1]}</div>

                <div class="hint">
                    Based on database records
                </div>

            </div>

        `).join("");


    // RECENT ORDERS

    document.getElementById("recent").innerHTML = `

        <table>

            <thead>
                <tr>
                    <th>ORDER</th>
                    <th>CUSTOMER</th>
                    <th>AMOUNT</th>
                    <th>STATUS</th>
                </tr>
            </thead>

            <tbody>

                ${db.orders.slice(-4).reverse().map(order => `

                    <tr>
                        <td>#${order[0]}</td>
                        <td>${escapeHTML(order[1])}</td>
                        <td>${money(order[3])}</td>
                        <td>${tag(order[4])}</td>
                    </tr>

                `).join("")}

            </tbody>

        </table>

    `;


    // RIDER AVAILABILITY

    const statuses = ["AVAILABLE", "BUSY", "INACTIVE"];

    document.getElementById("availability").innerHTML =

        statuses.map(status => {

            const count = db.riders.filter(
                rider => rider[5] === status
            ).length;

            const percentage = db.riders.length
                ? count / db.riders.length * 100
                : 0;

            return `

                <div class="bar-row">

                    <div class="bar-label">
                        ${tag(status)}
                    </div>

                    <div class="bar-bg">
                        <div class="bar" style="width:${percentage}%"></div>
                    </div>

                    <div class="bar-value">${count}</div>

                </div>

            `;

        }).join("");

}


// ==========================================
// RIDER MANAGEMENT
// ==========================================

function openRiderModal() {
    document.getElementById("riderModal").classList.add("show");
}

function closeRiderModal() {
    document.getElementById("riderModal").classList.remove("show");
}

async function addRider() {

    const name = document.getElementById("rName").value.trim();

    const phone = document.getElementById("rPhone").value.trim();

    const vehicle = document.getElementById("rVehicle").value;

    const number = document.getElementById("rNumber").value.trim();

    if (!name || !phone || !vehicle || !number) {
        alert("Please fill all rider details.");
        return;
    }

    if (!/^\d{10}$/.test(phone)) {
        alert("Please enter a valid 10-digit phone number.");
        return;
    }

    try {

        await apiRequest("riders.php", "POST", {
            name: name,
            phone: phone,
            vehicle: vehicle,
            vehicle_number: number
        });

        closeRiderModal();

        document.getElementById("rName").value = "";
        document.getElementById("rPhone").value = "";
        document.getElementById("rNumber").value = "";

        await loadAllData();

        alert("Rider added successfully!");

    } catch (error) {

        alert(error.message);

    }

}


// ==========================================
// ORDER MANAGEMENT
// ==========================================

function openOrderModal() {

    const customerSelect = document.getElementById("orderCustomer");

    const restaurantSelect = document.getElementById("orderRestaurant");

    customerSelect.innerHTML =
        `<option value="">Select Customer</option>`;

    restaurantSelect.innerHTML =
        `<option value="">Select Restaurant</option>`;

    db.customers.forEach(customer => {

        customerSelect.innerHTML += `
            <option value="${customer[0]}">
                ${escapeHTML(customer[1])}
            </option>
        `;

    });

    db.restaurants.forEach(restaurant => {

        restaurantSelect.innerHTML += `
            <option value="${restaurant[0]}">
                ${escapeHTML(restaurant[1])}
            </option>
        `;

    });

    document.getElementById("orderDate").value =
        new Date().toISOString().split("T")[0];

    document.getElementById("orderModal").classList.add("show");

}

function closeOrderModal() {
    document.getElementById("orderModal").classList.remove("show");
}

async function addOrder() {

    const customerId = Number(
        document.getElementById("orderCustomer").value
    );

    const restaurantId = Number(
        document.getElementById("orderRestaurant").value
    );

    const amount = Number(
        document.getElementById("orderAmount").value
    );

    const date = document.getElementById("orderDate").value;

    if (!customerId || !restaurantId || !date || amount <= 0) {

        alert("Please enter all valid order details.");

        return;
    }

    try {

        await apiRequest("orders.php", "POST", {

            customer_id: customerId,

            restaurant_id: restaurantId,

            total_amount: amount,

            payment_method: "UPI"

        });

        closeOrderModal();

        document.getElementById("orderAmount").value = "";

        await loadAllData();

        alert("New order added successfully!");

    } catch (error) {

        alert(error.message);

    }

}


// ==========================================
// ORDER ASSIGNMENT
// ==========================================

function openAssignModal(orderId = null) {

    const orderSelect = document.getElementById("assignOrder");

    const riderSelect = document.getElementById("assignRider");

    orderSelect.innerHTML =
        `<option value="">Select Pending Order</option>`;

    riderSelect.innerHTML =
        `<option value="">Select Available Rider</option>`;

    // PENDING ORDERS

    db.orders.filter(order =>

        order[4] === "PLACED"

    ).forEach(order => {

        orderSelect.innerHTML += `

            <option value="${order[0]}">

                Order #${order[0]} - ${escapeHTML(order[1])}

                (${money(order[3])})

            </option>

        `;

    });

    // AVAILABLE RIDERS

    db.riders.filter(rider =>

        rider[5] === "AVAILABLE"

    ).forEach(rider => {

        riderSelect.innerHTML += `

            <option value="${rider[0]}">

                ${escapeHTML(rider[1])} - ${escapeHTML(rider[3])}

            </option>

        `;

    });

    document.getElementById("deliveryFee").value = 40;

    if (orderId) {
        orderSelect.value = orderId;
    }

    document.getElementById("assignModal").classList.add("show");

}

function closeAssignModal() {
    document.getElementById("assignModal").classList.remove("show");
}

function quickAssign(orderId) {
    openAssignModal(orderId);
}

async function assignRiderToOrder() {

    const orderId = Number(
        document.getElementById("assignOrder").value
    );

    const riderId = Number(
        document.getElementById("assignRider").value
    );

    if (!orderId || !riderId) {

        alert("Please select an order and rider.");

        return;
    }

    try {

        await apiRequest("assignments.php", "POST", {

            order_id: orderId,

            rider_id: riderId

        });

        closeAssignModal();

        await loadAllData();

        alert("Rider assigned successfully!");

    } catch (error) {

        alert(error.message);

    }

}


// ==========================================
// ASSIGNMENT PAGE
// ==========================================

function renderAssignment() {

    const pendingOrders = db.orders.filter(order =>

        order[4] === "PLACED"

    );

    const assignedDeliveries = db.deliveries.filter(delivery =>

        !["DELIVERED", "CANCELLED"].includes(delivery[7])

    );

    const availableRiders = db.riders.filter(rider =>

        rider[5] === "AVAILABLE"

    );

    const summary = [

        ["Pending Orders", pendingOrders.length, "📋"],

        ["Available Riders", availableRiders.length, "🛵"],

        ["Active Assignments", assignedDeliveries.length, "➜"],

        ["Total Riders", db.riders.length, "👥"]

    ];

    document.getElementById("assignment-summary").innerHTML =

        summary.map(item => `

            <div class="card">

                <div class="card-top">
                    <span>${item[0]}</span>
                    <span class="card-icon">${item[2]}</span>
                </div>

                <div class="number">${item[1]}</div>

                <div class="hint">Current database records</div>

            </div>

        `).join("");


    // PENDING ORDERS

    const pendingElement =
        document.getElementById("pending-orders");

    if (!pendingOrders.length) {

        pendingElement.innerHTML =
            `<div class="empty">No pending orders available.</div>`;

    } else {

        pendingElement.innerHTML = `

            <table>

                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Restaurant</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    ${pendingOrders.map(order => `

                        <tr>

                            <td>#${order[0]}</td>

                            <td>${escapeHTML(order[1])}</td>

                            <td>${escapeHTML(order[2])}</td>

                            <td>${money(order[3])}</td>

                            <td>${tag(order[4])}</td>

                            <td>
                                <button class="btn"
                                    onclick="quickAssign(${order[0]})">
                                    Assign Rider
                                </button>
                            </td>

                        </tr>

                    `).join("")}

                </tbody>

            </table>

        `;

    }


    // ASSIGNMENT RECORDS

    const assignmentElement =
        document.getElementById("assignment-table");

    if (!db.deliveries.length) {

        assignmentElement.innerHTML =
            `<div class="empty">No assignment records found.</div>`;

    } else {

        assignmentElement.innerHTML = `

            <table>

                <thead>
                    <tr>
                        <th>Delivery ID</th>
                        <th>Order</th>
                        <th>Rider</th>
                        <th>Delivery Fee</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    ${db.deliveries.map(delivery => `

                        <tr>

                            <td>#${delivery[0]}</td>

                            <td>${escapeHTML(delivery[2])}</td>

                            <td>${escapeHTML(delivery[1])}</td>

                            <td>${money(delivery[6])}</td>

                            <td>${tag(delivery[7])}</td>

                        </tr>

                    `).join("")}

                </tbody>

            </table>

        `;

    }

}


// ==========================================
// DELIVERY STATUS UPDATE
// ==========================================

async function updateDeliveryStatus(deliveryId, newStatus) {

    if (!newStatus) return;

    try {

        await apiRequest("deliveries.php", "POST", {

            delivery_id: deliveryId,

            status: newStatus

        });

        await loadAllData();

        alert("Delivery status updated successfully!");

    } catch (error) {

        alert(error.message);

        await loadAllData();

    }

}


// ==========================================
// RIDER EARNINGS
// ==========================================

function renderEarnings() {

    const completedDeliveries = db.deliveries.filter(delivery =>

        delivery[7] === "DELIVERED"

    );

    const totalEarnings = completedDeliveries.reduce(

        (sum, delivery) => sum + Number(delivery[6]),

        0

    );

    const totalDeliveries = completedDeliveries.length;

    const averageEarning = totalDeliveries

        ? totalEarnings / totalDeliveries

        : 0;

    const summary = [

        ["Total Earnings", money(totalEarnings), "₹"],

        ["Completed Deliveries", totalDeliveries, "📦"],

        ["Average Per Delivery", money(averageEarning), "📊"]

    ];

    document.getElementById("earnings-summary").innerHTML =

        summary.map(item => `

            <div class="card">

                <div class="card-top">
                    <span>${item[0]}</span>
                    <span class="card-icon">${item[2]}</span>
                </div>

                <div class="number">${item[1]}</div>

                <div class="hint">Calculated from database</div>

            </div>

        `).join("");


    // RIDER-WISE EARNINGS

    const earningElement =
        document.getElementById("table-earnings");

    if (!db.earnings.length) {

        earningElement.innerHTML =
            `<div class="empty">No rider earnings found.</div>`;

    } else {

        earningElement.innerHTML = `

            <table>

                <thead>
                    <tr>
                        <th>Rider ID</th>
                        <th>Rider Name</th>
                        <th>Completed Deliveries</th>
                        <th>Total Earnings</th>
                    </tr>
                </thead>

                <tbody>

                    ${db.earnings.map(rider => `

                        <tr>

                            <td>${rider.rider_id}</td>

                            <td>${escapeHTML(rider.rider_name)}</td>

                            <td>${rider.total_deliveries}</td>

                            <td>
                                <strong>
                                    ${money(rider.total_earnings)}
                                </strong>
                            </td>

                        </tr>

                    `).join("")}

                </tbody>

            </table>

        `;

    }


    // DELIVERY-WISE EARNINGS

    const detailElement =
        document.getElementById("earning-details");

    if (!completedDeliveries.length) {

        detailElement.innerHTML =
            `<div class="empty">No completed deliveries yet.</div>`;

    } else {

        detailElement.innerHTML = `

            <table>

                <thead>
                    <tr>
                        <th>Delivery ID</th>
                        <th>Order</th>
                        <th>Rider</th>
                        <th>Delivery Fee</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    ${completedDeliveries.map(delivery => `

                        <tr>

                            <td>#${delivery[0]}</td>

                            <td>${escapeHTML(delivery[2])}</td>

                            <td>${escapeHTML(delivery[1])}</td>

                            <td>${money(delivery[6])}</td>

                            <td>${tag(delivery[7])}</td>

                        </tr>

                    `).join("")}

                </tbody>

            </table>

        `;

    }

}


// ==========================================
// PAYMENT STATUS UPDATE
// ==========================================

async function updatePaymentStatus(paymentId, status) {

    if (!paymentId || !status) return;

    try {

        await apiRequest("payments.php", "POST", {

            payment_id: paymentId,

            payment_status: status

        });

        await loadAllData();

        alert("Payment status updated successfully!");

    } catch (error) {

        alert(error.message);

    }

}


// ==========================================
// REFRESH ALL WEBSITE DATA
// ==========================================

function refreshAll() {

    renderDashboard();

    Object.keys(columns).forEach(key => {

        renderTable(key);

    });

    renderAssignment();

    renderEarnings();

}


// ==========================================
// SEARCH TABLE
// ==========================================

function searchTable(key, value) {

    renderTable(key, value);

}


// ==========================================
// INITIALIZE WEBSITE
// ==========================================

async function initializeWebsite() {

    await loadAllData();

}



// ==========================================
// START APPLICATION
// ==========================================

initializeWebsite();

// MONTHLY REVENUE CHART

fetch("backend/analytics.php")
.then(response => response.json())
.then(data => {

    const months = data.monthly_revenue.map(
        item => item.month
    );

    const revenues = data.monthly_revenue.map(
        item => item.revenue
    );

    const ctx = document.getElementById("revenueChart");

    new Chart(ctx, {
        type: "bar",

        data: {
            labels: months,

            datasets: [{
                label: "Monthly Revenue (₹)",
                data: revenues,
                backgroundColor: "#36a2eb",
                borderRadius: 8
            }]
        },

        options: {
            responsive: true,

            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

})
.catch(error => {
    console.error("Analytics Error:", error);
});