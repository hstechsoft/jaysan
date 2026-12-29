
var urlParams = new URLSearchParams(window.location.search);
var phone_id = urlParams.get('phone_id');
var current_user_id = localStorage.getItem("ls_uid");
var current_user_name = localStorage.getItem("ls_uname");
var quotationDashboardData = [];

var quotationDashboardPage = 0;
$(document).ready(function () {

    $("#menu_bar").load('menu.html',
        function () {
            var lo = (window.location.pathname.split("/").pop());
            var web_addr = "#" + (lo.substring(0, lo.indexOf(".")))


            if ($(web_addr).find("a").hasClass('nav-link')) {
                $(web_addr).find("a").toggleClass('active')
            }
            else if ($(web_addr).find("a").hasClass('dropdown-item')) {
                $(web_addr).parent().parent().find("a").eq(0).toggleClass('active')
            }


        }
    );



    check_login();
    // get_quotation_no();
    get_quotation_dashboard();

    $("#unamed").text(localStorage.getItem("ls_uname"))

    $('#customer_name').on('input', function () {
        //check the value not empty
        $('#customer_contact').val("");
        $('#customer_address').val("");
        if ($('#customer_name').val() != "") {
            $('#customer_name').data("cus_id", '');
            $('#customer_name').autocomplete({
                //get data from databse return as array of object which contain label,value

                source: function (request, response) {
                    $.ajax({
                        url: "php/assign_product_customer_autocomplete.php",
                        type: "get", //send it through get method
                        data: {

                            term: request.term


                        },
                        dataType: "json",
                        success: function (data) {

                            console.log(data);
                            response($.map(data, function (item) {
                                return {
                                    value: item.cus_name,
                                    cus_id: item.cus_id,
                                    phone: item.cus_phone,
                                    address: item.cus_address,
                                    // part_name: item.part_name
                                    // part_name: item.part_name
                                };
                            }));

                        }

                    });
                },
                minLength: 2,
                cacheLength: 0,
                select: function (event, ui) {

                    $(this).data("cus_id", ui.item.cus_id);
                    //   $('#part_name_out').data("selected-part_id", ui.item.id);
                    //   $('#part_name_out').val(ui.item.part_name)
                    //  get_bom(ui.item.id)
                    $("#customer_contact").val(ui.item.phone);
                    $("#customer_address").val(ui.item.address);



                },

            }).autocomplete("instance")._renderItem = function (ul, item) {
                return $("<li>")
                    .append("<div style='font-size:12px;'><strong>" + item.label + "</strong> - " + item.phone + "</div>")
                    .appendTo(ul);
            };
        }

    });

    $('#emp_id').on('input', function () {
        //check the value not empty
        if ($('#emp_id').val() != "") {
            $('#emp_id').data("emp_id", '');

            $('#emp_id').autocomplete({
                //get data from databse return as array of object which contain label,value

                source: function (request, response) {
                    $.ajax({
                        url: "php/get_employee_auto.php",
                        type: "get", //send it through get method
                        data: {

                            emp_name: request.term


                        },
                        dataType: "json",
                        success: function (data) {

                            console.log(data);
                            response($.map(data, function (item) {
                                return {
                                    label: item.emp_name,
                                    value: item.emp_name,
                                    cus_id: item.emp_id,
                                    phone: item.cus_phone,
                                    // part_name: item.part_name
                                };
                            }));

                        }

                    });
                },
                minLength: 2,
                cacheLength: 0,
                select: function (event, ui) {

                    $(this).data("emp_id", ui.item.cus_id);
                    //   $('#part_name_out').data("selected-part_id", ui.item.id);
                    //   $('#part_name_out').val(ui.item.part_name)
                    //  get_bom(ui.item.id)



                },

            }).autocomplete("instance")._renderItem = function (ul, item) {
                return $("<li>")
                    .append("<div style='font-size:12px;'><strong>" + item.label + "</strong></div>")
                    .appendTo(ul);
            };
        }

    });

    $('#pro_head_emp_id').on('input', function () {
        //check the value not empty
        if ($('#pro_head_emp_id').val() != "") {
            $('#pro_head_emp_id').data("emp_id", '');

            $('#pro_head_emp_id').autocomplete({
                //get data from databse return as array of object which contain label,value

                source: function (request, response) {
                    $.ajax({
                        url: "php/get_employee_auto.php",
                        type: "get", //send it through get method
                        data: {

                            emp_name: request.term


                        },
                        dataType: "json",
                        success: function (data) {

                            console.log(data);
                            response($.map(data, function (item) {
                                return {
                                    label: item.emp_name,
                                    value: item.emp_name,
                                    cus_id: item.emp_id,
                                    phone: item.cus_phone,
                                    // part_name: item.part_name
                                };
                            }));

                        }

                    });
                },
                minLength: 2,
                cacheLength: 0,
                select: function (event, ui) {

                    $(this).data("emp_id", ui.item.cus_id);
                    //   $('#part_name_out').data("selected-part_id", ui.item.id);
                    //   $('#part_name_out').val(ui.item.part_name)
                    //  get_bom(ui.item.id)



                },

            }).autocomplete("instance")._renderItem = function (ul, item) {
                return $("<li>")
                    .append("<div style='font-size:12px;'><strong>" + item.label + "</strong></div>")
                    .appendTo(ul);
            };
        }

    });

    $('#store_emp_id').on('input', function () {
        //check the value not empty
        if ($('#store_emp_id').val() != "") {
            $('#store_emp_id').data("emp_id", '');

            $('#store_emp_id').autocomplete({
                //get data from databse return as array of object which contain label,value

                source: function (request, response) {
                    $.ajax({
                        url: "php/get_employee_auto.php",
                        type: "get", //send it through get method
                        data: {

                            emp_name: request.term


                        },
                        dataType: "json",
                        success: function (data) {

                            console.log(data);
                            response($.map(data, function (item) {
                                return {
                                    label: item.emp_name,
                                    value: item.emp_name,
                                    cus_id: item.emp_id,
                                    phone: item.cus_phone,
                                    // part_name: item.part_name
                                };
                            }));

                        }

                    });
                },
                minLength: 2,
                cacheLength: 0,
                select: function (event, ui) {

                    $(this).data("emp_id", ui.item.cus_id);
                    //   $('#part_name_out').data("selected-part_id", ui.item.id);
                    //   $('#part_name_out').val(ui.item.part_name)
                    //  get_bom(ui.item.id)



                },

            }).autocomplete("instance")._renderItem = function (ul, item) {
                return $("<li>")
                    .append("<div style='font-size:12px;'><strong>" + item.label + "</strong></div>")
                    .appendTo(ul);
            };
        }

    });

    $('#accounts_emp_id').on('input', function () {
        //check the value not empty
        if ($('#accounts_emp_id').val() != "") {
            $('#accounts_emp_id').data("emp_id", '');

            $('#accounts_emp_id').autocomplete({
                //get data from databse return as array of object which contain label,value

                source: function (request, response) {
                    $.ajax({
                        url: "php/get_employee_auto.php",
                        type: "get", //send it through get method
                        data: {

                            emp_name: request.term


                        },
                        dataType: "json",
                        success: function (data) {

                            console.log(data);
                            response($.map(data, function (item) {
                                return {
                                    label: item.emp_name,
                                    value: item.emp_name,
                                    cus_id: item.emp_id,
                                    phone: item.cus_phone,
                                    // part_name: item.part_name
                                };
                            }));

                        }

                    });
                },
                minLength: 2,
                cacheLength: 0,
                select: function (event, ui) {

                    $(this).data("emp_id", ui.item.cus_id);
                    //   $('#part_name_out').data("selected-part_id", ui.item.id);
                    //   $('#part_name_out').val(ui.item.part_name)
                    //  get_bom(ui.item.id)



                },

            }).autocomplete("instance")._renderItem = function (ul, item) {
                return $("<li>")
                    .append("<div style='font-size:12px;'><strong>" + item.label + "</strong></div>")
                    .appendTo(ul);
            };
        }

    });

    $('#parent_quotation_id').on('input', function () {

        if ($('#parent_quotation_id').val() != "") {

            $('#parent_quotation_id').data("quotation_id", '');

            $('#parent_quotation_id').autocomplete({

                source: function (request, response) {

                    $.ajax({
                        url: "php/get_quotation_no_auto.php",
                        type: "GET",
                        data: {
                            quotation_no: request.term
                        },
                        dataType: "json",

                        success: function (data) {

                            console.log(data);

                            response($.map(data, function (item) {

                                return {
                                    label: item.quotation_no + " - " + item.cus_name,
                                    value: item.quotation_no,
                                    quotation_id: item.quotation_id,
                                    cus_name: item.cus_name
                                };

                            }));

                        }

                    });

                },

                minLength: 2,

                select: function (event, ui) {

                    $(this).data("quotation_id", ui.item.quotation_id);

                }

            }).autocomplete("instance")._renderItem = function (ul, item) {

                return $("<li>")
                    .append(`
                    <div style="font-size:12px;padding:5px;">
                        <strong>${$("<div>").text(item.value).html()}</strong>
                        <div class="text-muted">
                            ${$("<div>").text(item.cus_name).html()}
                        </div>
                    </div>
                `)
                    .appendTo(ul);

            };

        } else {

            $('#parent_quotation_id').data("quotation_id", '');

        }

    });


    $("#search_quotation_btn").on("click", function () {
        quotationDashboardPage = 0;
        get_quotation_dashboard();
    });

    $("#reset_quotation_filter").on("click", function () {

        $("#quotationFilterBody").find("input, select").val("");

        $("#quotation_page_size").val("100");

        quotationDashboardPage = 0;

        get_quotation_dashboard();
    });

    $("#quotation_page_size").on("change", function () {
        quotationDashboardPage = 0;
        get_quotation_dashboard();
    });

    $("#quotation_prev_page").on("click", function () {

        if (quotationDashboardPage > 0) {
            quotationDashboardPage--;
            get_quotation_dashboard();
        }

    });

    $("#quotation_next_page").on("click", function () {
        quotationDashboardPage++;
        get_quotation_dashboard();
    });

    $("#quotation_dashboard_body").on("click", ".view-quotation-dashboard", function () {

        var quotation_id = $(this).data("id");

        if (quotation_id > 0) {
            window.open("quotation_print.html?quotation_id=" + quotation_id, "_blank");
        } else {
            salert("Warning", "Quotation ID is missing.", "warning");
        }

    });

    $("#quotation_dashboard_body").on("click", ".detailed-quotation-view-btn", function () {

        var quotation_id = Number($(this).data("id"));

        if (quotation_id > 0) {

            loadDetailedQuotation(quotation_id);

            var modalElement = document.getElementById("detailed_quotation_modal");

            var modal = bootstrap.Modal.getOrCreateInstance(modalElement);

            modal.show();

        } else {

            salert("Warning", "Quotation ID is missing.", "warning");

        }

    });



    $(document).on("click", ".qd-view-snapshot", function () {

        var revision_id = Number($(this).data("id"));

        var quotation = quotationDashboardData.find(function (item) {
            return item.revision_history?.some(function (revision) {
                return Number(revision.id) === revision_id;
            });
        });

        if (!quotation) {
            salert("Error", "Quotation not found.", "error");
            return;
        }

        var revision = quotation.revision_history.find(function (item) {
            return Number(item.id) === revision_id;
        });

        if (!revision) {
            salert("Error", "Revision details not found.", "error");
            return;
        }

        var snapshot = revision.quotation_snapshot;

        // Handle JSON stored as a string
        if (typeof snapshot === "string") {
            try {
                snapshot = JSON.parse(snapshot);
            } catch (error) {
                $("#quotation_snapshot_content").html(
                    `<div class="snapshot-empty">Invalid quotation snapshot.</div>`
                );

                bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("quotation_snapshot_modal")
                ).show();

                return;
            }
        }

        if (!snapshot || typeof snapshot !== "object") {
            $("#quotation_snapshot_content").html(
                `<div class="snapshot-empty">No snapshot data available.</div>`
            );
        } else {

            var html = "";

            Object.entries(snapshot).forEach(function ([key, value]) {

                html += renderSnapshotObject(
                    snapshotFormatKey(key),
                    value
                );

            });

            $("#quotation_snapshot_content").html(html);
        }

        bootstrap.Modal.getOrCreateInstance(
            document.getElementById("quotation_snapshot_modal")
        ).show();

    });




});

function setCurrentParcelDateTime() {
    const now = new Date();

    // Format: YYYY-MM-DDTHH:mm
    const currentDateTime = new Date(
        now.getTime() - now.getTimezoneOffset() * 60000
    ).toISOString().slice(0, 16);

    $("#parcel_on").val(currentDateTime);
}


function calc_totals() {

    var subtotal = 0;
    var discount = 0;
    var grand_total = 0;
    var state = $("#state").val() || "";

    var products = [];

    $("#parts_list_tbody tr").each(function () {

        var qty = parseFloat($(this).find(".form_qty").val()) || 0;
        var price = parseFloat($(this).find(".form_price").val()) || 0;
        var row_discount = parseFloat($(this).find(".form_discount").val()) || 0;
        var row_gst = parseFloat($(this).find(".form_gst").val()) || 0;

        var gross = qty * price;
        var net_discount = gross * (row_discount / 100);
        var net_total = gross - net_discount;

        products.push({
            quotation_part_qty: qty,
            quotation_part_price: price,
            quotation_part_discount: row_discount,
            quotation_part_gst: row_gst
        });

        subtotal += gross;
        discount += net_discount;

        grand_total += net_total;

    });

    // Calculate GST grouped by percentage
    var gstResult = calculateGST1(products, state);

    // Add GST to grand total
    grand_total += gstResult.totalGST;

    // Display totals
    $("#subtotal_text").text(formatINR(subtotal));

    $("#discount_text").text(formatINR(discount));

    $("#gst_text").html(gstResult.html);

    $("#grand_total_text").text(formatINR(grand_total));

}

function calculateGST1(products, state) {

    const gstGroups = {};

    products.forEach(function (product) {

        const gstRate = parseFloat(
            product.quotation_part_gst || 0
        );

        const qty = parseFloat(
            product.quotation_part_qty || 0
        );

        const price = parseFloat(
            product.quotation_part_price || 0
        );

        const discount = parseFloat(
            product.quotation_part_discount || 0
        );

        // Calculate taxable amount after discount
        const gross = qty * price;

        const taxableAmount = gross - (gross * discount / 100);

        if (!gstGroups[gstRate]) {
            gstGroups[gstRate] = {
                taxableAmount: 0,
                gstAmount: 0
            };
        }

        gstGroups[gstRate].taxableAmount += taxableAmount;

        gstGroups[gstRate].gstAmount +=
            taxableAmount * gstRate / 100;

    });

    let gstHtml = "";
    let totalGST = 0;

    Object.keys(gstGroups)
        .sort((a, b) => Number(a) - Number(b))
        .forEach(function (rate) {

            const gstAmount = Number(
                gstGroups[rate].gstAmount.toFixed(2)
            );

            totalGST += gstAmount;

            if (state === "outside") {

                // IGST
                gstHtml += `
                    <div class="d-flex justify-content-between">
                        <span>IGST ${rate}%</span>
                        <span>${formatINR(gstAmount)}</span>
                    </div>
                `;

            } else {

                // SGST + CGST
                const halfGST = Number((gstAmount / 2).toFixed(2));

                gstHtml += `
                    <div class="d-flex justify-content-between">
                        <span>SGST ${Number(rate) / 2}%</span>
                        <span>${formatINR(halfGST)}</span>
                    </div>

                    <div class="d-flex justify-content-between">
                        <span>CGST ${Number(rate) / 2}%</span>
                        <span>${formatINR(halfGST)}</span>
                    </div>
                `;

            }

        });

    return {
        html: gstHtml,
        totalGST: Number(totalGST.toFixed(2))
    };

}

function formatINR(amount) {
    return "₹" + Number(amount || 0).toLocaleString("en-IN", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}



function get_quotation_dashboard() {

    var limit = parseInt($("#quotation_page_size").val()) || 100;
    var offset = quotationDashboardPage * limit;

    $.ajax({
        url: "php/get_quotation_dashboard.php",
        type: "POST",
        dataType: "json",

        data: {
            from_date: $("#from_date").val(),
            to_date: $("#to_date").val(),
            quotation_no: $("#quotation_no").val(),
            customer: $("#customer_name").val(),

            emp_id: $("#emp_id").data("emp_id"),
            pro_head_emp_id: $("#pro_head_emp_id").data("emp_id"),
            store_emp_id: $("#store_emp_id").data("emp_id"),
            accounts_emp_id: $("#accounts_emp_id").data("emp_id"),

            status: $("#status").val(),
            section_status: $("#section_status").val(),
            workflow_status: $("#workflow_status").val(),
            approval_level: $("#approval_level").val(),

            payment_status: $("#payment_status").val(),
            delivery_status: $("#delivery_status").val(),

            min_amount: $("#min_amount").val(),
            max_amount: $("#max_amount").val(),

            parent_quotation_id: $("#parent_quotation_id").data("quotation_id"),

            limit: limit,
            offset: offset
        },

        success: function (response) {

            console.log(response);

            if (response.status === "success") {

                console.log("Dashboard Summary:", response.summary);
                console.log("Quotation Details:", response.data);

                // Update dashboard cards
                $("#total_quotations_count").text(
                    response.summary.total_quotations
                );

                $("#pending_quotations_count").text(
                    response.summary.pending
                );

                $("#total_received_amount").text(
                    formatINR(response.summary.total_received)
                );

                $("#delivered_quotations_count").text(
                    response.summary.delivered
                );

                // Update pagination
                var total = parseInt(response.total_filtered) || 0;
                var returned = parseInt(response.total_returned) || 0;

                $("#quotation_result_count").text(total + " Records");

                $("#quotation_current_page").text(
                    quotationDashboardPage + 1
                );

                var start = total === 0 ? 0 : offset + 1;
                var end = Math.min(offset + returned, total);

                $("#quotation_pagination_info").text(
                    "Showing " + start + " - " + end + " of " + total + " records"
                );

                $("#quotation_prev_page").prop(
                    "disabled",
                    quotationDashboardPage === 0
                );

                $("#quotation_next_page").prop(
                    "disabled",
                    offset + returned >= total
                );

                // Render quotation table
                render_quotation_dashboard(response.data);

            } else {

                salert("Error", response.message || "Unable to load quotations.", "error");

            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch quotation dashboard.", "error");
        }
    });
}


function escapeQuotationHTML(value) {
    return $("<div>").text(value ?? "").html();
}

function render_quotation_dashboard(data) {

    var tbody = $("#quotation_dashboard_body");
    quotationDashboardData = Array.isArray(data) ? data : [];

    tbody.empty();

    if (!Array.isArray(data) || data.length === 0) {

        tbody.html(`
            <tr>
                <td colspan="10" class="text-center py-5 text-muted">
                    <i class="fa fa-folder-open fa-2x mb-2 d-block"></i>
                    No quotations found.
                </td>
            </tr>
        `);

        return;
    }

    data.forEach(function (item, index) {

        var payment = item.payment_summary || {};

        var quotationNo = escapeQuotationHTML(item.quotation_no);
        var customerName = escapeQuotationHTML(item.cus_name);
        var customerPhone = escapeQuotationHTML(item.cus_phone);

        var createdBy = escapeQuotationHTML(item.created_by_name);
        var productionHead = escapeQuotationHTML(item.production_head_name);
        var storeEmployee = escapeQuotationHTML(item.store_employee_name);

        var amount = Number(item.total_amount || 0);
        var received = Number(payment.total_received || 0);
        var balance = Number(payment.balance || 0);

        var paymentStatus = payment.payment_status || "unpaid";
        var deliveryStatus = item.delivery_status || "not_dispatched";

        var paymentClass = {
            unpaid: "danger",
            partially_paid: "warning",
            fully_paid: "success"
        }[paymentStatus] || "info";

        var deliveryClass = {
            not_dispatched: "warning",
            dispatched: "info",
            delivered: "success"
        }[deliveryStatus] || "secondary";

        var workflow = escapeQuotationHTML(
            (item.workflow_status || "").replaceAll("_", " ")
        );

        var approvalLevel = escapeQuotationHTML(
            (item.current_approval_level || "").replaceAll("_", " ")
        );

        var row = `
            <tr>

                <td>${index + 1}</td>

                <td>
                    <a href="javascript:void(0)"
                       class="quotation-number view-quotation-dashboard"
                       data-id="${Number(item.quotation_id)}">
                        ${quotationNo}
                    </a>

                    <span class="sub-text">
                        ${escapeQuotationHTML(item.dated)}
                    </span>

                    ${item.parent_quotation_no ? `
                        <span class="sub-text">
                            Parent: ${escapeQuotationHTML(item.parent_quotation_no)}
                        </span>
                    ` : ""}
                </td>

                <td>
                    <strong>${customerName}</strong>
                    <span class="sub-text">${customerPhone}</span>
                </td>

                <td>
                    ${createdBy || "-"}
                </td>

                <td>
                    <div><strong>Production:</strong> ${productionHead || "-"}</div>
                    <span class="sub-text">
                        Store: ${storeEmployee || "-"}
                    </span>
                </td>

                <td>
                    <strong class="amount-text">
                        ${formatINR(amount)}
                    </strong>
                    <span class="sub-text">
                        Balance: ${formatINR(balance)}
                    </span>
                </td>

                <td>
                    <span class="q-status ${paymentClass}">
                        ${paymentStatus.replaceAll("_", " ")}
                    </span>

                    <span class="sub-text">
                        Received: ${formatINR(received)}
                    </span>
                </td>

                <td>
                    <span class="q-status info">
                        ${workflow || "-"}
                    </span>

                    <span class="sub-text">
                        ${approvalLevel || "-"}
                    </span>
                </td>

                <td>
                    <span class="q-status ${deliveryClass}">
                        ${deliveryStatus.replaceAll("_", " ")}
                    </span>
                </td>

                <td>
                    <button type="button"
                        class="action-btn view-quotation-dashboard"
                        data-id="${Number(item.quotation_id)}"
                        title="View quotation">
                        <i class="fa fa-eye"></i>
                    </button>
                    <button type="button"
                        class="action-btn detailed-quotation-view-btn"
                        data-id="${Number(item.quotation_id)}"
                        title="View quotation details">
                        <i class="fa fa-info-circle"></i>
                    </button>
                </td>

            </tr>
        `;

        tbody.append(row);

    });

}


// modal functions for quotation dashboard

function qdEscape(value) {
    return $("<div>").text(value ?? "").html();
}

function qdDate(value) {
    if (!value) return "-";

    return qdEscape(String(value).replace("T", " "));
}

function qdStatus(value) {
    return qdEscape(
        String(value || "-").replaceAll("_", " ")
    );
}

function qdEmpty(message) {
    return `
        <div class="qd-empty">
            <i class="fa fa-folder-open fa-2x mb-2 d-block"></i>
            ${qdEscape(message || "No records available")}
        </div>
    `;
}

function qdSection(title, icon, content) {
    return `
        <div class="qd-section">
            <div class="qd-section-title">
                <i class="fa ${icon}"></i>
                ${qdEscape(title)}
            </div>
            ${content}
        </div>
    `;
}

function qdInfo(label, value) {
    return `
        <div class="qd-info-item">
            <small>${qdEscape(label)}</small>
            <strong>${qdEscape(value || "-")}</strong>
        </div>
    `;
}

function qdTable(headers, rows) {

    if (!rows || rows.length === 0) {
        return qdEmpty("No records available");
    }

    return `
        <div class="qd-table-wrapper">
            <table class="table table-bordered qd-table">
                <thead>
                    <tr>
                        ${headers.map(h => `<th>${qdEscape(h)}</th>`).join("")}
                    </tr>
                </thead>
                <tbody>
                    ${rows.map(row => `
                        <tr>
                            ${row.map(cell => `<td>${cell ?? "-"}</td>`).join("")}
                        </tr>
                    `).join("")}
                </tbody>
            </table>
        </div>
    `;
}


// --------------------------------------------------
// LOAD DETAILED QUOTATION
// --------------------------------------------------

function loadDetailedQuotation(quotation_id) {

    var quotation = quotationDashboardData.find(function (item) {
        return Number(item.quotation_id) === Number(quotation_id);
    });

    if (!quotation) {
        salert("Error", "Quotation details not found. Please refresh the dashboard.", "error");
        return;
    }

    renderDetailedQuotation(quotation);
}


// --------------------------------------------------
// MAIN DETAIL RENDERER
// --------------------------------------------------

function renderDetailedQuotation(q) {

    var payment = q.payment_summary || {};

    var products = q.products || [];
    var approvals = q.workflow_history || [];
    var revisions = q.revision_history || [];
    var changes = q.product_changes || [];
    var payments = q.payment_history || [];
    var advances = q.advance_payment_history || [];
    var deliveries = q.delivery_details || [];

    var quotationNo = qdEscape(q.quotation_no);

    // Header
    $("#detail_quotation_no").text(quotationNo);

    $("#detail_parent_quotation").text(
        q.parent_quotation_no
            ? "Parent Quotation: " + q.parent_quotation_no
            : ""
    );

    $("#detail_status_badge").text(qdStatus(q.status));

    $("#detail_workflow_badge").text(
        qdStatus(q.workflow_status)
    );


    // --------------------------------------------------
    // OVERVIEW TAB
    // --------------------------------------------------

    var overview = "";

    overview += `
        <div class="qd-summary-grid">

            <div class="qd-summary-card">
                <small>Quotation Amount</small>
                <strong>${formatINR(q.total_amount)}</strong>
            </div>

            <div class="qd-summary-card">
                <small>Direct Payments</small>
                <strong>${formatINR(payment.direct_paid)}</strong>
            </div>

            <div class="qd-summary-card">
                <small>Advance Used</small>
                <strong>${formatINR(payment.advance_used)}</strong>
            </div>

            <div class="qd-summary-card">
                <small>Balance</small>
                <strong>${formatINR(payment.balance)}</strong>
            </div>

        </div>
    `;

    overview += qdSection(
        "Quotation Information",
        "fa-file-invoice",
        `<div class="qd-info-grid">
            ${qdInfo("Quotation Number", q.quotation_no)}
            ${qdInfo("Parent Quotation", q.parent_quotation_no)}
            ${qdInfo("Quotation Date", q.dated)}
            ${qdInfo("Valid Until", q.valid_until)}
            ${qdInfo("Revision Number", q.revision_no)}
            ${qdInfo("Quotation Amount", formatINR(q.total_amount))}
            ${qdInfo("Status", q.status)}
            ${qdInfo("Section Status", q.section_status)}
            ${qdInfo("Workflow Status", q.workflow_status)}
            ${qdInfo("Current Approval Level", q.current_approval_level)}
        </div>`
    );

    overview += qdSection(
        "Customer Information",
        "fa-user",
        `<div class="qd-info-grid">
            ${qdInfo("Customer Name", q.cus_name)}
            ${qdInfo("Phone Number", q.cus_phone)}
            ${qdInfo("Customer ID", q.cus_id)}
            ${qdInfo("GST Number", q.cus_gst)}
            ${qdInfo("State", q.state)}
            ${qdInfo("Customer Address", q.cus_addr)}
            ${qdInfo("Ship To Name", q.ship_to_name)}
            ${qdInfo("Ship To Phone", q.ship_to_phone)}
            ${qdInfo("Ship To Address", q.ship_to_addr)}
        </div>`
    );

    overview += qdSection(
        "Employee Information",
        "fa-users",
        `<div class="qd-info-grid">
            ${qdInfo("Created By", q.created_by_name)}
            ${qdInfo("Created Date", q.created_at)}
            ${qdInfo("Production Head", q.production_head_name)}
            ${qdInfo("Production Remark", q.pro_head_remark)}
            ${qdInfo("Store Employee", q.store_employee_name)}
            ${qdInfo("Store Remark", q.store_remark)}
            ${qdInfo("Parent Store Employee", q.parent_store_employee_name)}
            ${qdInfo("Accounts Employee", q.accounts_employee_name)}
            ${qdInfo("Accounts Remark", q.accounts_remark)}
            ${qdInfo("Completed Date", q.completed_at)}
        </div>`
    );

    overview += qdSection(
        "Quotation Remarks",
        "fa-comment",
        `<div class="small text-secondary">
            ${qdEscape(q.remark || "No remarks available")}
        </div>`
    );

    $("#qd_overview_content").html(overview);


    // --------------------------------------------------
    // PRODUCTS TAB
    // --------------------------------------------------

    var productRows = products.map(function (p, i) {

        var qty = Number(p.final_qty ?? p.qty ?? 0);
        var price = Number(p.final_price ?? p.price ?? 0);
        var discount = Number(p.final_discount ?? p.discount ?? 0);
        var gst = Number(p.final_gst ?? p.gst ?? 0);

        var taxable = qty * price * (1 - discount / 100);
        var gstAmount = taxable * gst / 100;
        var total = taxable + gstAmount;

        return [
            i + 1,
            qdEscape(p.part_id),
            qdEscape(p.hsn),
            qty,
            qdEscape(p.final_uom ?? p.uom),
            formatINR(price),
            discount + "%",
            gst + "%",
            formatINR(total),
            `<span class="q-status info">${qdStatus(p.item_status)}</span>`
        ];

    });

    $("#qd_products_content").html(
        qdSection(
            "Quotation Products",
            "fa-boxes-stacked",
            qdTable(
                [
                    "#", "Part ID", "HSN", "Qty", "UOM",
                    "Price", "Discount", "GST", "Total", "Status"
                ],
                productRows
            )
        )
    );


    // --------------------------------------------------
    // APPROVAL HISTORY TAB
    // --------------------------------------------------

    var approvalHTML = "";

    if (approvals.length === 0) {

        approvalHTML = qdEmpty("No approval history available");

    } else {

        approvalHTML = `<div class="qd-timeline">`;

        approvals.forEach(function (a) {

            approvalHTML += `
                <div class="qd-timeline-item">
                    <span class="qd-timeline-dot"></span>

                    <div class="qd-timeline-content">

                        <strong>
                            ${qdEscape(a.action || "-")}
                        </strong>

                        <small>
                            <i class="fa fa-user me-1"></i>
                            ${qdEscape(a.action_employee_name || "Unknown employee")}
                        </small>

                        <small>
                            <i class="fa fa-clock me-1"></i>
                            ${qdDate(a.created_at)}
                        </small>

                        <small>
                            ${qdEscape(a.approval_level || "-")}
                            ${a.revision_no ? " | Revision " + qdEscape(a.revision_no) : ""}
                        </small>

                        <p>
                            ${qdEscape(a.from_status || "-")}
                            <i class="fa fa-arrow-right mx-1"></i>
                            ${qdEscape(a.to_status || "-")}
                        </p>

                        ${a.remarks ? `
                            <p><strong>Remarks:</strong> ${qdEscape(a.remarks)}</p>
                        ` : ""}

                    </div>
                </div>
            `;

        });

        approvalHTML += `</div>`;
    }

    $("#qd_approvals_content").html(
        qdSection(
            "Quotation Approval Timeline",
            "fa-list-check",
            approvalHTML
        )
    );


    // --------------------------------------------------
    // REVISIONS TAB
    // --------------------------------------------------

    var revisionRows = revisions.map(function (r) {

        var snapshot = r.quotation_snapshot || {};

        var snapshotSummary = "";

        if (snapshot && typeof snapshot === "object") {
            snapshotSummary = "Snapshot available";
        } else {
            snapshotSummary = "Snapshot unavailable";
        }

        return [
            qdEscape(r.revision_no),
            qdEscape(r.revised_by_name),
            qdEscape(r.revision_type),
            qdDate(r.created_at),
            qdEscape(r.remark || "-"),
            `<button class="btn btn-outline-primary btn-sm qd-view-snapshot d-none"
                type="button"
                data-id="${Number(r.id)}">
                <i class="fa fa-eye"></i> View
            </button>`
        ];

    });

    $("#qd_revisions_content").html(
        qdSection(
            "Quotation Revision History",
            "fa-clock-rotate-left",
            qdTable(
                [
                    "Revision",
                    "Revised By",
                    "Revision Type",
                    "Date",
                    "Remarks",
                    "Snapshot"
                ],
                revisionRows
            )
        )
    );


    // --------------------------------------------------
    // PRODUCT CHANGES TAB
    // --------------------------------------------------

    var changeRows = changes.map(function (c) {

        return [
            qdEscape(c.revision_no),
            qdEscape(c.field_name),
            qdEscape(c.old_value || "-"),
            qdEscape(c.new_value || "-"),
            qdEscape(c.changed_by_name),
            qdEscape(c.reviewed_by_name || "-"),
            qdEscape(c.change_status),
            qdDate(c.created_at)
        ];

    });

    $("#qd_changes_content").html(
        qdSection(
            "Product Field Changes",
            "fa-pen-to-square",
            qdTable(
                [
                    "Revision",
                    "Field",
                    "Old Value",
                    "New Value",
                    "Changed By",
                    "Reviewed By",
                    "Change Status",
                    "Date"
                ],
                changeRows
            )
        )
    );


    // --------------------------------------------------
    // PAYMENTS TAB
    // --------------------------------------------------

    var paymentHTML = "";

    paymentHTML += `
        <div class="qd-summary-grid">

            <div class="qd-summary-card">
                <small>Quotation Amount</small>
                <strong>${formatINR(payment.total_amount)}</strong>
            </div>

            <div class="qd-summary-card">
                <small>Direct Paid</small>
                <strong>${formatINR(payment.direct_paid)}</strong>
            </div>

            <div class="qd-summary-card">
                <small>Advance Used</small>
                <strong>${formatINR(payment.advance_used)}</strong>
            </div>

            <div class="qd-summary-card">
                <small>Balance</small>
                <strong>${formatINR(payment.balance)}</strong>
            </div>

        </div>
    `;

    var directRows = payments.map(function (p) {

        return [
            qdEscape(p.payment_id),
            "Direct Payment",
            formatINR(p.amount),
            qdDate(p.payment_date),
            qdEscape(p.ref_no),
            qdEscape(p.utr_no),
            qdEscape(p.approved_by_name || "-"),
            qdDate(p.approved_date),
            `<span class="q-status ${p.sts === "approved" ? "success" : "warning"}">
                ${qdStatus(p.sts)}
            </span>`
        ];

    });

    paymentHTML += qdSection(
        "Direct Payment History",
        "fa-money-bill-transfer",
        qdTable(
            [
                "Payment ID",
                "Type",
                "Amount",
                "Payment Date",
                "Reference",
                "UTR",
                "Approved By",
                "Approved Date",
                "Status"
            ],
            directRows
        )
    );

    var advanceRows = advances.map(function (a) {

        return [
            qdEscape(a.advance_id),
            qdEscape(a.source_advance_id),
            formatINR(a.amount),
            qdEscape(a.ref_no),
            qdEscape(a.utr_no),
            qdEscape(a.allocated_by_name),
            qdEscape(a.approved_by_name),
            qdDate(a.dated),
            qdStatus(a.source_payment_status)
        ];

    });

    paymentHTML += qdSection(
        "Advance Payments Used",
        "fa-wallet",
        qdTable(
            [
                "Advance ID",
                "Source Advance",
                "Amount",
                "Reference",
                "UTR",
                "Allocated By",
                "Original Payment Approved By",
                "Allocated Date",
                "Original Payment Status"
            ],
            advanceRows
        )
    );

    $("#qd_payments_content").html(paymentHTML);


    // --------------------------------------------------
    // DELIVERY TAB
    // --------------------------------------------------

    var deliveryHTML = "";

    if (deliveries.length === 0) {

        deliveryHTML = qdEmpty("Delivery details have not been entered yet");

    } else {

        deliveries.forEach(function (d, index) {

            // Only allow relative upload paths or HTTP(S) image URLs.
            function safePhotoURL(path) {
                if (!path) return "";

                var value = String(path).trim();

                if (/^https?:\/\//i.test(value)) {
                    return value;
                }

                if (/^[a-zA-Z0-9_./-]+$/.test(value) && !value.includes("..")) {
                    return value;
                }

                return "";
            }

            var lrPhoto = safePhotoURL(d.lr_vehicel_photo);
            var referencePhoto = safePhotoURL(d.reference_photo);

            deliveryHTML += `
                <div class="qd-section">

                    <div class="qd-section-title">
                        <i class="fa fa-truck"></i>
                        Delivery Record ${index + 1}
                    </div>

                    <div class="qd-info-grid">

                        ${qdInfo("Parcel On", d.parcel_on)}
                        ${qdInfo("Expected Delivery", d.delivery_date)}
                        ${qdInfo("Parcel Kept By", d.parcel_by)}
                        ${qdInfo("Payment By", d.parcel_payment_by)}
                        ${qdInfo("Parcel Amount", formatINR(d.parcel_amount))}
                        ${qdInfo("Parcel Type", d.parcel_type)}
                        ${qdInfo("LR / Vehicle Number", d.lr_vehicle_no)}
                        ${qdInfo("Delivery Employee", d.delivery_employee_name)}
                        ${qdInfo("Created At", d.created_at)}

                    </div>

                    ${d.delivery_remarks ? `
                        <div class="mt-3 small">
                            <strong>Delivery Remarks:</strong>
                            <div class="text-secondary mt-1">
                                ${qdEscape(d.delivery_remarks)}
                            </div>
                        </div>
                    ` : ""}

                    <div class="mt-3 d-flex flex-wrap gap-3">

                        ${lrPhoto ? `
                            <div>
                                <small class="d-block text-muted mb-1">LR / Vehicle Photo</small>
                                <a href="php/${qdEscape(lrPhoto)}" target="_blank" rel="noopener">
                                    <img src="php/${qdEscape(lrPhoto)}"
                                        class="qd-photo" alt="LR Vehicle Photo">
                                </a>
                            </div>
                        ` : ""}

                        ${referencePhoto ? `
                            <div>
                                <small class="d-block text-muted mb-1">Reference Photo</small>
                                <a href="php/${qdEscape(referencePhoto)}" target="_blank" rel="noopener">
                                    <img src="php/${qdEscape(referencePhoto)}"
                                        class="qd-photo" alt="Reference Photo">
                                </a>
                            </div>
                        ` : ""}

                    </div>

                </div>
            `;

        });

    }

    $("#qd_delivery_content").html(deliveryHTML);

}

// revision snapshot modal content population logic

function snapshotEscape(value) {
    return $("<div>").text(value ?? "").html();
}

function snapshotFormatKey(key) {
    return String(key)
        .replace(/_/g, " ")
        .replace(/\b\w/g, function (letter) {
            return letter.toUpperCase();
        });
}

function renderSnapshotObject(title, data) {

    if (!data || typeof data !== "object") {
        return "";
    }

    var html = `
        <div class="snapshot-section">
            <div class="snapshot-section-title">
                <i class="fa fa-folder-open me-2 text-primary"></i>
                ${snapshotEscape(title)}
            </div>
    `;

    // Array: display records as a table
    if (Array.isArray(data)) {

        if (data.length === 0) {
            html += `<div class="snapshot-empty">No records available</div>`;
        } else if (typeof data[0] === "object" && data[0] !== null) {

            var keys = Object.keys(data[0]);

            html += `
                <div class="snapshot-table-wrapper">
                    <table class="table table-bordered snapshot-table">
                        <thead>
                            <tr>
                                ${keys.map(key => `
                                    <th>${snapshotEscape(snapshotFormatKey(key))}</th>
                                `).join("")}
                            </tr>
                        </thead>
                        <tbody>
                            ${data.map(function (row) {
                return `
                                    <tr>
                                        ${keys.map(function (key) {
                    var value = row[key];

                    if (value !== null && typeof value === "object") {
                        value = JSON.stringify(value);
                    }

                    return `<td>${snapshotEscape(value ?? "-")}</td>`;
                }).join("")}
                                    </tr>
                                `;
            }).join("")}
                        </tbody>
                    </table>
                </div>
            `;

        } else {

            html += `
                <div class="d-flex flex-wrap gap-2">
                    ${data.map(value => `
                        <span class="badge bg-light text-dark border">
                            ${snapshotEscape(value)}
                        </span>
                    `).join("")}
                </div>
            `;
        }

    } else {

        html += `<div class="snapshot-grid">`;

        Object.entries(data).forEach(function ([key, value]) {

            // Nested objects and arrays get their own section
            if (value !== null && typeof value === "object") {
                return;
            }

            html += `
                <div class="snapshot-field">
                    <small>${snapshotEscape(snapshotFormatKey(key))}</small>
                    <strong>${snapshotEscape(value ?? "-")}</strong>
                </div>
            `;

        });

        html += `</div>`;

        // Render nested objects and arrays
        Object.entries(data).forEach(function ([key, value]) {

            if (value !== null && typeof value === "object") {
                html += renderSnapshotObject(snapshotFormatKey(key), value);
            }

        });

    }

    html += `</div>`;

    return html;
}









function insert_new_process(processId) {

    $.ajax({
        url: "php/insert_nprocess.php",
        type: "get", //send it through get method
        data: {

            process_id: processId,
            edit_process_id: edit_process_id,
            input_part_id: sel_input_part_id,
            output_part_id: sel_output_part_id,
        },
        success: function (response) {
            console.log(response);



            if (response.trim()) {
                sessionStorage.setItem('editProcessId', response.trim());
                sessionStorage.setItem('breadcrumb', $('#out_breadcrumb').html());
                // Reload the page
                location.reload();
            }





        },
        error: function (xhr) {
            //Do Something to handle error
        }
    });




}













function check_login() {

    if (localStorage.getItem("logemail") == null && phone_id == null) {
        window.location.replace("login.html");
    }
    else if (localStorage.getItem("logemail") == null && phone_id != null) {
        get_current_userid_byphoneid();
        $('#menu_bar').hide()
    }

    else {

    }
}


function get_current_userid_byphoneid() {
    $.ajax({
        url: "php/get_current_employee_id_byphoneid.php",
        type: "get", //send it through get method
        data: {
            phone_id: phone_id,


        },
        success: function (response) {


            if (response.trim() != "error") {
                var obj = JSON.parse(response);


                console.log(response);


                obj.forEach(function (obj) {
                    current_user_id = obj.emp_id;
                    current_user_name = obj.emp_name;
                });

                //    get_sales_order()
            }

            else {
                salert("Error", "User ", "error");
            }



        },
        error: function (xhr) {
            //Do Something to handle error
        }
    });
}


function shw_toast(title, des, theme) {


    $('.toast-title').text(title);
    $('.toast-description').text(des);
    var toast = new bootstrap.Toast($('#myToast'));
    toast.show();
}

function get_millis(t) {

    var dt = new Date(t);
    return dt.getTime();
}



function get_cur_millis() {
    var dt = new Date();
    return dt.getTime();
}


function get_today_date() {
    var date = new Date();

    var day = date.getDate();
    var month = date.getMonth() + 1;
    var year = date.getFullYear();

    var hour = date.getHours();
    var mins = date.getMinutes();

    console.log(mins)

    if (month < 10) month = "0" + month;
    if (day < 10) day = "0" + day;

    var today = year + "-" + month + "-" + day + "T" + hour + ":" + mins;
    return today;
}

function get_today_start_millis() {
    var date = new Date();

    var day = date.getDate();
    var month = date.getMonth() + 1;
    var year = date.getFullYear();

    if (month < 10) month = "0" + month;
    if (day < 10) day = "0" + day;

    var today = year + "-" + month + "-" + day + "T00:00";

    return get_millis(today)

}


function get_today_end_millis() {
    var date = new Date();

    var day = date.getDate();
    var month = date.getMonth() + 1;
    var year = date.getFullYear();

    if (month < 10) month = "0" + month;
    if (day < 10) day = "0" + day;

    var today = year + "-" + month + "-" + day + "T23:59";

    return get_millis(today)

}

function salert(title, text, icon) {


    Swal.fire({
        title: title,
        text: text,
        icon: icon,
    });
}



function millis_to_date(millis) {
    var d = new Date(millis); // Parameter should be long value


    return d.toLocaleString('en-GB');

}