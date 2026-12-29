
var urlParams = new URLSearchParams(window.location.search);
var phone_id = urlParams.get('phone_id');
var current_user_id = localStorage.getItem("ls_uid");
var current_user_name = localStorage.getItem("ls_uname");
var physical_stock_array = [];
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
    get_bank_details();

    $("#emp_id").val(current_user_id);

    $("#unamed").text(localStorage.getItem("ls_uname"))

    $("#searchBankInput").on("keyup", function () {
        var value = $(this).val().toLowerCase();

        $("#bank_details_tbody tr").filter(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });


    $("#qrCode").on("change", function () {

        const file = this.files[0];

        if (!file) {
            $("#qrCodePreview").addClass("d-none").attr("src", "");
            $("#qrCodePlaceholder").removeClass("d-none");
            return;
        }

        if (!["image/jpeg", "image/png"].includes(file.type)) {
            salert("Warning", "Please select a JPG or PNG image.", "warning");
            this.value = "";
            return;
        }

        const reader = new FileReader();

        reader.onload = function (e) {
            $("#qrCodePreview")
                .attr("src", e.target.result)
                .removeClass("d-none");

            $("#qrCodePlaceholder").addClass("d-none");
        };

        reader.readAsDataURL(file);
    });



    $("#addBankBtn").on("click", function () {

        $("#bankForm")[0].reset();

        $("#bank_id").val("");

        $("#bankFormModalLabel").text("Add Bank Details");

        $("#saveBankBtn").show();
        $("#updateBankBtn").hide();

        $("#qrCodePreview").attr("src", "").addClass("d-none");
        $("#qrCodePlaceholder").removeClass("d-none");

        $("#bankFormModal").modal("show");
    });


    $("#bankForm").on("submit", function (e) {

        e.preventDefault();

        if (!validateBankForm()) {
            return;
        }

        const formdata = new FormData(this);

        // Include employee ID
        formdata.set("emp_id", $("#emp_id").val());

        const bankId = $("#bank_id").val();

        if (bankId) {
            update_bank_details(formdata);
        } else {
            insert_bank_details(formdata);
        }
    });



    $("#bank_details_tbody").on("click", ".editBankBtn", function () {

        const bankId = $(this).data("id");
        const empId = $("#emp_id").val();
        if (!bankId) {
            salert("Warning", "Invalid bank ID.", "warning");
            return;
        }
        get_single_bank_details(bankId, empId);

    });



});

function validateBankForm() {

    const bankName = $("#bankName").val().trim();
    const referenceName = $("#bankReferenceName").val().trim();
    const branchName = $("#branchName").val().trim();
    const accountNumber = $("#accountNumber").val().trim();
    const ifscCode = $("#ifscCode").val().trim().toUpperCase();
    const holderName = $("#accountHolderName").val().trim();
    const upiId = $("#upiId").val().trim();
    const qrFile = $("#qrCode")[0].files[0];

    if (!bankName || !referenceName || !branchName ||
        !accountNumber || !ifscCode || !holderName) {

        salert("Warning", "Please fill all required fields.", "warning");
        return false;
    }

    if (!/^[0-9]{6,30}$/.test(accountNumber)) {
        salert("Warning", "Please enter a valid account number.", "warning");
        return false;
    }

    if (!/^[A-Z]{4}0[A-Z0-9]{6}$/.test(ifscCode)) {
        salert("Warning", "Please enter a valid IFSC code.", "warning");
        return false;
    }

    if (upiId && !/^[a-zA-Z0-9._-]+@[a-zA-Z0-9]+$/.test(upiId)) {
        salert("Warning", "Please enter a valid UPI ID.", "warning");
        return false;
    }

    if (qrFile) {

        if (!["image/jpeg", "image/png"].includes(qrFile.type)) {
            salert("Warning", "Only JPG and PNG images are allowed.", "warning");
            return false;
        }

        if (qrFile.size > 2 * 1024 * 1024) {
            salert("Warning", "QR code image must be less than 2 MB.", "warning");
            return false;
        }
    }

    $("#ifscCode").val(ifscCode);

    return true;
}

function insert_bank_details(formdata) {

    $("#saveBankBtn").prop("disabled", true);

    $.ajax({
        url: "php/insert_bank_details.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", response.message, "success");

                $("#bankFormModal").modal("hide");

                setTimeout(function () {
                    location.reload();
                }, 1000);

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to save bank details.", "error");
        },

        complete: function () {
            $("#saveBankBtn").prop("disabled", false);
        }
    });
}

function update_bank_details(formdata) {

    $("#updateBankBtn").prop("disabled", true);

    $.ajax({
        url: "php/update_bank_details.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", response.message, "success");

                $("#bankFormModal").modal("hide");

                setTimeout(function () {
                    location.reload();
                }, 1000);

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to update bank details.", "error");
        },

        complete: function () {
            $("#updateBankBtn").prop("disabled", false);
        }
    });
}


function get_single_bank_details(bankId, empId) {

    $.ajax({
        url: "php/get_bank_details.php",
        type: "POST",
        dataType: "json",

        data: {
            bank_id: bankId,
            emp_id: empId
        },

        success: function (response) {

            if (response.status !== "success") {
                salert("Error", response.message, "error");
                return;
            }

            const bank = response.data;

            $("#bankForm")[0].reset();

            $("#bank_id").val(bank.id);
            $("#bankName").val(bank.bank_name);
            $("#bankReferenceName").val(bank.bank_reference_name);
            $("#branchName").val(bank.branch_name);
            $("#accountNumber").val(bank.account_number);
            $("#ifscCode").val(bank.ifsc_code);
            $("#accountHolderName").val(bank.account_holder_name);
            $("#branchAddress").val(bank.branch_address);
            $("#upiId").val(bank.upi_id);

            // Existing QR code preview
            if (bank.qr_code) {

                $("#qrCodePreview")
                    .attr("src", "php/" + bank.qr_code)
                    .removeClass("d-none");

                $("#qrCodePlaceholder").addClass("d-none");

            } else {

                $("#qrCodePreview")
                    .attr("src", "")
                    .addClass("d-none");

                $("#qrCodePlaceholder").removeClass("d-none");
            }

            $("#bankFormModalLabel").text("Edit Bank Details");

            $("#saveBankBtn").hide();
            $("#updateBankBtn").show();

            $("#bankFormModal").modal("show");
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch bank details.", "error");
        }
    });
}

function get_bank_details(empId) {

    $.ajax({
        url: "php/get_bank_details.php",
        type: "POST",
        dataType: "json",

        data: {
            emp_id: empId
        },

        success: function (response) {

            if (response.status !== "success") {
                salert("Error", response.message, "error");
                return;
            }

            $("#bank_details_tbody").empty();

            let count = 0;

            if (response.data.length === 0) {

                $("#bank_details_tbody").html(`
                    <tr>
                        <td colspan="7" class="text-center text-muted py-3">
                            No bank details found.
                        </td>
                    </tr>
                `);

                return;
            }

            response.data.forEach(function (obj) {

                count++;

                $("#bank_details_tbody").append(`
                    <tr>
                        <td class="text-center">${count}</td>
                        <td>${escapeBankHtml(obj.account_holder_name)}</td>
                        <td>${escapeBankHtml(obj.bank_name)}</td>
                        <td>${escapeBankHtml(obj.account_number)}</td>
                        <td>${escapeBankHtml(obj.ifsc_code)}</td>
                        <td>${obj.status == 'Active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-warning text-dark">Inactive</span>'}</td>

                        <td class="text-center">
                            <button type="button"
                                class="btn btn-warning btn-sm editBankBtn"
                                data-id="${obj.id}"
                                title="Edit Bank Details">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                        </td>
                    </tr>
                `);

            });

        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch bank details.", "error");
        }
    });
}


// Escape database values before inserting into HTML
function escapeBankHtml(value) {

    return $("<div>").text(value ?? "").html();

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