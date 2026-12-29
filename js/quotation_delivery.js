
var urlParams = new URLSearchParams(window.location.search);
var phone_id = urlParams.get('phone_id');
var current_user_id = localStorage.getItem("ls_uid");
var current_user_name = localStorage.getItem("ls_uname");
var physical_stock_array = [];
let lr_vehicle_photo_app = null;
let reference_photo_app = null;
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


    if (phone_id) {

        $("#lr_vehicel_photo, #reference_photo").addClass("d-none");
        $("#lr_vehicel_photo_m, #reference_photo_m").removeClass("d-none");
    }



    check_login();
    // get_quotation_no();
    get_delivery_quotation();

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

    $('#parcel_by').on('input', function () {
        //check the value not empty
        if ($('#parcel_by').val() != "") {
            $('#parcel_by').data("emp_id", '');

            $('#parcel_by').autocomplete({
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


    $("#lr_vehicel_photo_m").on("click", function (event) {
        event.preventDefault();

        if (window.AndroidBridge) {
            AndroidBridge.pickFile("image/*");
        }
    });

    $("#reference_photo_m").on("click", function (event) {
        event.preventDefault();

        if (window.AndroidBridge) {
            AndroidBridge.pickFile("image/*");
        }
    });

    $("#quotations_tbody").on("click", ".update-quotation", function () {
        var quotation_id = $(this).data("quotation-id") || 0;

        if (quotation_id > 0) {
            $("#quotation_id").val(quotation_id);
            $("#emp_id").val(current_user_id);
            setCurrentParcelDateTime();
            $("#openQuotationModal").modal("show");
        } else {
            salert("Warning", "Quotation ID is missing.", "warning");
        }
    });

    $("#quotations_tbody").on("click", ".view-quotation", function () {
        var quotation_id = $(this).data("quotation-id") || 0;

        if (quotation_id > 0) {
            window.open("quotation_print.html?quotation_id=" + quotation_id, "_blank");
        } else {
            salert("Warning", "Quotation ID is missing.", "warning");
        }
    });

    $("#delivery_quotation_form").on("submit", function (e) {
        e.preventDefault();

        var quotation_id = $("#quotation_id").val() || 0;

        if (quotation_id > 0) {
            insert_delivery_quotation();
        } else {
            salert("Warning", "Quotation ID is missing.", "warning");
        }
    });


});


function onAndroidFileSelected(base64Data, fileName, fileType, uploadType) {

    let byteCharacters = atob(base64Data);
    let byteNumbers = new Array(byteCharacters.length);

    for (let i = 0; i < byteCharacters.length; i++) {
        byteNumbers[i] = byteCharacters.charCodeAt(i);
    }

    let blob = new Blob(
        [new Uint8Array(byteNumbers)],
        { type: fileType }
    );

    let file = new File([blob], fileName, {
        type: fileType
    });

    if (uploadType === "lr") {
        lr_vehicle_photo_app = file;
    }

    if (uploadType === "reference") {
        reference_photo_app = file;
    }

    console.log("Android file selected:", file.name, file.size);
}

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

function get_delivery_quotation() {

    $.ajax({
        url: "php/get_delivery_quotation.php",
        type: "get",
        data: {},
        dataType: "json",
        success: function (response) {


            if (response.status === "success" && response.data.length > 0) {
                // Handle the retrieved quotations here
                console.log(response);

                var quotations = response.data;

                var quotationsTable = $("#quotations_tbody");
                quotationsTable.empty();
                var count = 1;
                quotations.forEach(function (quotation) {
                    var row = `<tr>
                        <td>${count}</td>
                        <td>${quotation.quotation_no} ${quotation.parent_quotation_no ? `<br><small class="badge bg-info text-dark">Parent: ${quotation.parent_quotation_no}</small>` : ''}</td>
                        <td>
                            ${quotation.cus_name} -
                            <strong class="text-primary">${quotation.cus_phone}</strong>
                            <br>
                            <div class="address-cell">
                                ${quotation.cus_addr}
                            </div>
                        </td>

                        <td>
                            ${quotation.ship_to_name} -
                            <strong class="text-primary">${quotation.ship_to_phone}</strong>
                            <br>
                            <small class="badge bg-secondary text-wrap text-start">
                                ${quotation.ship_to_addr}
                            </small>
                        </td>
                        <td>${quotation.created_at} <span class="small badge bg-secondary">By: ${quotation.employee_name}</span></td>
                        <td>${quotation.section_status}</td>
                        <td>
                            <button class="btn btn-primary btn-sm view-quotation" data-quotation-id="${quotation.quotation_id}"><i class="fa fa-eye"></i></button>
                            <button class="btn btn-secondary btn-sm update-quotation" data-quotation-id="${quotation.quotation_id}"><i class="fa fa-edit"></i></button>
                        </td>
                        </tr>`;
                    quotationsTable.append(row);
                    count++;
                });
            } else {
                console.log("No quotations found for this employee.");
            }

        },
        error: function (xhr) {
            console.log(xhr.responseText);
        }
    });

}


function insert_delivery_quotation() {

    var formData = new FormData();

    formData.append("quotation_id", $("#quotation_id").val());
    formData.append("emp_id", $("#emp_id").val());
    formData.append("parcel_on", $("#parcel_on").val());
    formData.append("delivery_date", $("#delivery_date").val());
    formData.append("parcel_by", $("#parcel_by").val());
    formData.append("parcel_payment_by", $("#parcel_payment_by").val());
    formData.append("parcel_amount", $("#parcel_amount").val());
    formData.append("parcel_type", $("#parcel_type").val());
    formData.append("lr_vehicle_no", $("#lr_vehicle_no").val());
    formData.append("delivery_remarks", $("#delivery_remarks").val());

    // Upload photos
    // LR / Vehicle Photo
    let lr_photo = $("#lr_vehicel_photo")[0].files[0] || lr_vehicle_photo_app;

    // Reference Photo
    let reference_photo = $("#reference_photo")[0].files[0] || reference_photo_app;

    if (lr_photo) {
        formData.append("lr_vehicel_photo", lr_photo);
    }

    if (reference_photo) {
        formData.append("reference_photo", reference_photo);
    }

    $("#save_delivery_quotation_btn").prop("disabled", true);

    $.ajax({
        url: "php/insert_delivery_quotation.php",
        type: "POST",
        data: formData,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            console.log(response);

            if (response.status === "success") {

                salert("success", "Delivery quotation inserted successfully.", "success");

                $("#delivery_quotation_form")[0].reset();

                $("#openQuotationModal").modal("hide");

                get_delivery_quotation();

            } else {

                salert("error", response.message || "Failed to insert delivery quotation.", "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Something went wrong while saving delivery details.", "error");
        },

        complete: function () {
            $("#save_delivery_quotation_btn").prop("disabled", false);
        }
    });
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