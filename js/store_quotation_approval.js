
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
    // get_quotation_no();
    get_store_quotation();
    get_payment_approved_quotation();
    get_country_list();

    $("#unamed").text(localStorage.getItem("ls_uname"))

    $('#customer_name').on('input', function () {
        //check the value not empty
        $('#customer_name').data("cus_id", '');
        $('#customer_contact').val("");
        $('#customer_address').val("");
        $('#customer_gst').val("");
        $('#customer_pincode').val("");
        if ($('#customer_name').val() != "") {
            $('#customer_name').autocomplete({
                //get data from databse return as array of object which contain label,value

                source: function (request, response) {
                    $.ajax({
                        url: "php/get_customer_autocomplete.php",
                        type: "get", //send it through get method
                        data: {

                            cus_name: request.term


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
                                    gst: item.cus_gst,
                                    pincode: item.pincode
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
                    $("#customer_gst").val(ui.item.gst);
                    $("#customer_pincode").val(ui.item.pincode);



                },

            }).autocomplete("instance")._renderItem = function (ul, item) {
                return $("<li>")
                    .append("<div style='font-size:12px;'><strong>" + item.label + "</strong> - " + item.phone + "</div>")
                    .appendTo(ul);
            };
        }

    });

    $('#ship_to_cus_name').on('input', function () {
        //check the value not empty
        $('#ship_to_cus_name').data("cus_id", '');
        $('#ship_to_cus_contact').val("");
        $('#ship_to_address').val("");
        $('#ship_to_cus_gst').val("");
        $('#ship_to_cus_pincode').val("");
        if ($('#ship_to_cus_name').val() != "") {
            $('#ship_to_cus_name').autocomplete({
                //get data from databse return as array of object which contain label,value

                source: function (request, response) {
                    $.ajax({
                        url: "php/get_customer_autocomplete.php",
                        type: "get", //send it through get method
                        data: {

                            cus_name: request.term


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
                                    gst: item.cus_gst,
                                    pincode: item.pincode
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
                    $("#ship_to_cus_contact").val(ui.item.phone);
                    $("#ship_to_address").val(ui.item.address);
                    $("#ship_to_cus_gst").val(ui.item.gst);
                    $("#ship_to_cus_pincode").val(ui.item.pincode);



                },

            }).autocomplete("instance")._renderItem = function (ul, item) {
                return $("<li>")
                    .append("<div style='font-size:12px;'><strong>" + item.label + "</strong> - " + item.phone + "</div>")
                    .appendTo(ul);
            };
        }

    });


    $("#same_as").on("change", function () {
        if ($(this).is(":checked")) {
            $("#ship_to_cus_name").val($("#customer_name").val()).data("cus_id", $("#customer_name").data("cus_id"));
            $("#ship_to_address").val($("#customer_address").val());
            $("#ship_to_cus_contact").val($("#customer_contact").val());
            $("#ship_to_cus_gst").val($("#customer_gst").val());
            $("#ship_to_cus_pincode").val($("#customer_pincode").val());
        } else {
            $("#ship_to_cus_name").val("").data("cus_id", "");
            $("#ship_to_address").val("");
            $("#ship_to_cus_contact").val("");
            $("#ship_to_cus_gst").val("");
            $("#ship_to_cus_pincode").val("");
        }
    });

    $("#country").on("change", function () {
        $("#ship_to_state").empty();
        $("#ship_to_state").append('<option value="">Select state</option>');
        var country_id = $(this).val();
        if (country_id === "") {
            return;
        }
        get_states(country_id);
    });

    $("#ship_to_state").on("change", function () {
        var state_name = $("#ship_to_state option:selected").data("state");

        if (state_name.toLowerCase() === "tamil nadu") {
            $("#state").val("within");
        }
        else {
            $("#state").val("outside");
        }
    });


    $('#parts').on('input', function () {

        //check the value not empty
        $(this).removeData("part_id");
        $(this).removeData("part_no");
        $(this).removeData("gstrate");
        $(this).removeData("hsn_code");
        $(this).removeData("baseunits");

        if ($('#parts').val() != "") {
            $('#parts').autocomplete({
                //get data from database return as array of object which contain label,value
                source: function (request, response) {
                    $.ajax({
                        url: "php/get_part_name_auto_wel.php",
                        type: "get", //send it through get method
                        data: {
                            term: "name",
                            part: request.term,
                            godwon_id: '',
                            department_id: '',
                            section_id: '',
                        },
                        dataType: "json",
                        success: function (data) {
                            console.log(data);
                            response($.map(data, function (item) {
                                return {
                                    label: item.part_name + "-" + item.part_no,
                                    value: item.part_name,
                                    id: item.part_id,
                                    part_no: item.part_no,
                                    gstrate: item.gstrate,
                                    hsn_code: item.hsn_code,
                                    baseunits: item.baseunits,

                                };
                            }));
                        }
                    });
                },
                minLength: 2,
                cacheLength: 0,
                select: function (event, ui) {
                    $(this).data("part_id", ui.item.id);
                    $(this).data("part_no", ui.item.part_no);
                    $(this).data("gstrate", ui.item.gstrate);
                    $(this).data("hsn_code", ui.item.hsn_code);
                    $(this).data("baseunits", ui.item.baseunits);

                },
            }).autocomplete("instance")._renderItem = function (ul, item) {
                return $("<li>")
                    .append("<div><strong>" + item.value + "</strong> - " + item.part_no + "</div>")
                    .appendTo(ul);
            };
        }
    });

    $("#add_parts_btn").on("click", function () {
        var part_id = $("#parts").data("part_id");
        var part_no = $("#parts").data("part_no");
        var gstrate = $("#parts").data("gstrate");
        var hsn_code = $("#parts").data("hsn_code");
        var baseunits = $("#parts").data("baseunits");
        var part_name = $("#parts").val();
        console.log("Part ID: " + part_id + ", Part No: " + part_no);

        if ($("#parts_list_tbody tr").prop("id") === "empty_parts_row") {
            $("#parts_list_tbody").empty();
        }
        var s_no = $("#parts_list_tbody tr").length + 1;


        $("#parts_list_tbody").append(`<tr data-part-id="${part_id}">
                                            <td>${s_no}</td>
                                            <td>${part_name} <span class="text-muted">(${part_no})</span></td>
                                            <td>
                                                <input type="number" class="form-control form-control-sm form_qty"
                                                    placeholder="Qty">
                                            </td>
                                            <td>
                                                <select class="form-select form-select-sm form_uom">
                                                    <option value="Nos" $   {baseunits === 'Nos' ? 'selected' : ''}>Nos</option>
                                                    <option value="No" ${baseunits === 'No' ? 'selected' : ''}>No</option>
                                                    <option value="NUM" ${baseunits === 'NUM' ? 'selected' : ''}>NUM</option>
                                                    <option value="Pcs" ${baseunits === 'Pcs' ? 'selected' : ''}>Pcs</option>
                                                    <option value="Sets" ${baseunits === 'Sets' ? 'selected' : ''}>Sets</option>
                                                    <option value="Sheet" ${baseunits === 'Sheet' ? 'selected' : ''}>Sheet</option>
                                                    <option value="kgs" ${baseunits === 'kgs' ? 'selected' : ''}>kgs</option>
                                                    <option value="Ltr" ${baseunits === 'Ltr' ? 'selected' : ''}>Ltr</option>
                                                    <option value="mls" ${baseunits === 'mls' ? 'selected' : ''}>mls</option>
                                                    <option value="Mts" ${baseunits === 'Mts' ? 'selected' : ''}>Mts</option>
                                                    <option value="mtrs" ${baseunits === 'mtrs' ? 'selected' : ''}>mtrs</option>
                                                    <option value="mm" ${baseunits === 'mm' ? 'selected' : ''}>mm</option>
                                                    <option value="CUM" ${baseunits === 'CUM' ? 'selected' : ''}>CUM</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control form-control-sm form_hsn"
                                                    placeholder="HSN Code" value="${hsn_code}"></td>
                                            <td>
                                                <input type="number" class="form-control form-control-sm form_price"
                                                    placeholder="Price">
                                            </td>
                                            <td class="form_gross"></td>
                                            <td>
                                                <input type="number" class="form-control form-control-sm form_discount"
                                                    placeholder="Discount %">
                                            </td>
                                            <td>
                                                <select class="form-select form-select-sm form_gst">
                                                    <option value="0%" ${gstrate === '0%' ? 'selected' : ''}>0%</option>
                                                    <option value="5" ${gstrate === '5' ? 'selected' : ''}>5%</option>
                                                    <option value="18" ${gstrate === '18' ? 'selected' : ''}>18%</option>
                                                    <option value="40" ${gstrate === '40' ? 'selected' : ''}>40%</option>
                                                </select>
                                            </td>
                                            <td class="form_net_total"></td>
                                            <td>
                                                <button class="btn btn-sm btn-danger delete_btn"><i
                                                        class="fas fa-trash-alt"></i></button>
                                            </td>
                                        </tr>`
        );


        part_id = $("#parts").removeData("part_id");
        part_no = $("#parts").removeData("part_no");
        $(this).removeData("gstrate");
        $(this).removeData("hsn_code");
        $(this).removeData("baseunits");
        part_name = $("#parts").val('');
    });

    $("#parts_list_tbody").on("click", ".delete_btn", function () {
        var row = $(this).closest("tr");
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                row.remove();
                $("#parts_list_tbody tr").each(function () {
                    var row = $(this);
                    row.find("td:first").text(row.index() + 1);
                });
                if ($("#parts_list_tbody tr").length === 0) {
                    $("#parts_list_tbody").append(`
                        <tr id="empty_parts_row">
                            <td colspan="12" class="text-center text-muted py-4">No parts added yet.</td>
                        </tr>
                    `);
                }
                calc_totals();
            }
        });
    });

    $("#parts_list_tbody").on("input", ".form_qty, .form_price, .form_discount", function () {
        // You can add code here to recalculate totals when price or discount changes
        var row = $(this).closest("tr");
        var qty = parseFloat(row.find(".form_qty").val()) || 0;
        var price = parseFloat(row.find(".form_price").val()) || 0;
        var discount = parseFloat(row.find(".form_discount").val()) || 0;
        var gst = parseFloat(row.find(".form_gst").val()) || 0;

        var gross = qty * price;
        var net_discount = gross * (discount / 100);
        var net_total = gross - net_discount;
        var gst_amount = net_total * (gst / 100);
        var total_with_gst = net_total + gst_amount;

        row.find(".form_gross").text(gross.toFixed(2));
        row.find(".form_net_total").text(total_with_gst.toFixed(2));
        calc_totals();
    });

    $("#parts_list_tbody").on("change", ".form_gst", function () {
        // You can add code here to recalculate totals when GST changes
        var row = $(this).closest("tr");
        var qty = parseFloat(row.find(".form_qty").val()) || 0;
        var price = parseFloat(row.find(".form_price").val()) || 0;
        var discount = parseFloat(row.find(".form_discount").val()) || 0;
        var gst = parseFloat(row.find(".form_gst").val()) || 0;

        var gross = qty * price;
        var net_discount = gross * (discount / 100);
        var net_total = gross - net_discount;
        // var gst_amount = net_total * (gst / 100);

        row.find(".form_gross").text(gross.toFixed(2));
        row.find(".form_net_total").text(net_total.toFixed(2));
        calc_totals();
    });

    $("#accept_quotation_btn").on("click", function () {
        var quotation_id = $(this).data("quotation_id");
        var emp_id = current_user_id;
        if (!quotation_id) {
            salert("Error", "Quotation ID is missing.", "error");
            return;
        }
        if (!emp_id) {
            salert("Error", "Employee ID is missing.", "error");
            return;
        }

        var mis_qty = 0;
        $("#parts_list_tbody tr").each(function () {
            var row = $(this);
            var original_qty = Number(row.find(".form_qty").val()) || 0;
            var available_qty = Number(row.find(".available_qty").val()) || 0;
            var pending_qty = original_qty - available_qty;
            mis_qty += pending_qty;
        });

        // Call the function to save the quotation draft with the prepared data.
        if (mis_qty > 0) {
            salert("Warning", "There are pending quantities for some items.", "warning");
            return;
        }
        save_store_quotation_approval(quotation_id, emp_id);
    });

    $("#parts_list_tbody").on("input", ".available_qty", function () {

        var row = $(this).closest("tr");

        var original_qty = Number(row.find(".form_qty").val()) || 0;
        var available_qty = Number($(this).val()) || 0;

        if (available_qty > original_qty) {
            available_qty = original_qty;
            $(this).val(original_qty);
        }

        var pending_qty = original_qty - available_qty;

        row.find(".pending_qty").val(pending_qty);

    });

    $("#request_corrections_quotation_btn").on("click", function () {

        var quotation_id = $(this).data("quotation_id");
        var quotation_no = $("#quotation_number").val();
        var store_action_remark = $("#store_action_remark").val() || "";

        if (!quotation_no) {
            salert("Error", "Quotation number is missing.", "error");
            return;
        }

        if (!quotation_id) {
            salert("Error", "Quotation ID is missing.", "error");
            return;
        }

        if (!store_action_remark) {
            salert("Warning", "Please provide a Store remark.", "warning");
            return;
        }

        var items = [];
        var validation_error = "";
        var has_pending_qty = false;

        $("#parts_list_tbody tr").each(function () {

            var row = $(this);

            var quotation_product_id = row.data("quotation-product-id") || 0;

            var available_value = row.find(".available_qty").val();
            var pending_value = row.find(".pending_qty").val();

            var available_qty = Number(available_value);
            var pending_qty = Number(pending_value);

            var expected_pending_date = $("#expected_pending_date").val() || "";
            var store_item_remark = row.find(".store_item_remark").val() || "";

            var original_qty = Number(row.find(".form_qty").val());

            if (!quotation_product_id) {
                validation_error = "Quotation product ID is missing.";
                return false;
            }

            // Validate quantity inputs
            if (
                available_value === "" ||
                pending_value === "" ||
                !Number.isFinite(available_qty) ||
                !Number.isFinite(pending_qty) ||
                available_qty < 0 ||
                pending_qty < 0
            ) {
                validation_error = "Please enter valid available and pending quantities.";
                return false;
            }

            // Validate requested quantity
            if (available_qty + pending_qty !== original_qty) {
                validation_error = "Available quantity and pending quantity must equal the requested quantity.";
                return false;
            }

            // Check whether any pending quantity exists
            if (pending_qty > 0) {
                has_pending_qty = true;
            }

            items.push({

                quotation_product_id: quotation_product_id,

                // Store allocation
                available_qty: available_qty,
                pending_qty: pending_qty,
                expected_pending_date: expected_pending_date,
                store_item_remark: store_item_remark,

                // Store revised product details
                store_price: Number(row.find(".form_price").val()) || 0,
                store_discount: Number(row.find(".form_discount").val()) || 0,
                store_hsn: row.find(".form_hsn").val() || "",
                store_gst: row.find(".form_gst").val() || 0,
                store_qty: Number(row.find(".form_qty").val()) || 0,
                store_uom: row.find(".form_uom").val() || "",
                store_part_id: row.data("part-id") || ""

            });

        });

        if (validation_error) {
            salert("Warning", validation_error, "warning");
            return;
        }

        if (items.length === 0) {
            salert("Warning", "Please add at least one valid product.", "warning");
            return;
        }

        // Expected date is mandatory only if pending quantity exists
        if (has_pending_qty && !$("#expected_pending_date").val()) {
            salert("Warning", "Please select the expected date for pending quantity.", "warning");
            return;
        }

        var quotation_data = {

            quotation_id: quotation_id,

            emp_id: current_user_id,

            store_remark: store_action_remark,

            items: JSON.stringify(items)

        };

        insert_store_quotation_correction(quotation_data);

    });


    $("#quotations_tbody").on("click", ".edit-quotation", function () {
        var quotation_id = $(this).data("quotation-id") || 0;

        if (quotation_id > 0) {
            get_single_quotation(quotation_id);
        } else {
            salert("Warning", "Quotation ID is missing.", "warning");
        }
    });

    $("#quotations_tbody, #approved_quotations_tbody").on("click", ".view-quotation", function () {
        var quotation_id = $(this).data("quotation-id") || 0;

        if (quotation_id > 0) {
            window.open("quotation_print.html?quotation_id=" + quotation_id, "_blank");
        } else {
            salert("Warning", "Quotation ID is missing.", "warning");
        }
    });

    $("#submit_quotation_btn").on("click", function () {

        const items = [];

        $("#parts_list_tbody tr").each(function () {

            const row = $(this);

            const part_id = row.data("part-id");
            const from_godown = row.data("from_godown") || ""; 

            if (!part_id || !from_godown) return;

            items.push({
                part_id: part_id,
                part_name: row.find(".form_part_name").val(),
                part_no: row.find(".form_part_no").val(),
                qty: row.find(".form_qty").val(),
                uom: row.find(".form_uom").val(),
                gst: row.find(".form_gst").val(),
                price: row.find(".form_price").val(),
                discount: row.find(".form_discount").val(),
                hsn: row.find(".form_hsn").val(),
                from_godown: from_godown
            });

        });

        if (items.length === 0) {
            salert("Warning", "Add at least one product.", "warning");
            return;
        }

        var quotation_id = $("#update_draft_btn").val() || "";
        var cus_id = $("#customer_name").data("cus_id") || "";
        var cus_phone = $("#customer_contact").val() || "";
        var cus_addr = $("#customer_address").val() || "";
        var cus_gst = $("#cus_gst").val() || "";
        var cus_pincode = $("#customer_pincode").val() || "";
        var dated = $("#quotation_date").val();
        var valid_until = $("#qu_validity").val();
        var ship_to_name = $("#ship_to_cus_name").val() || "";
        var ship_to_phone = $("#ship_to_cus_contact").val() || "";
        var ship_to_addr = $("#ship_to_address").val() || "";
        var ship_to_gst = $("#ship_to_cus_gst").val() || "";
        var ship_to_pincode = $("#ship_to_cus_pincode").val() || "";

        var country = $("#country").val() || "";
        var country_name = $("#country option:selected").data("country") || "";
        var ship_to_state = $("#ship_to_state").val() || "";
        var ship_to_state_name = $("#ship_to_state option:selected").data("state") || "";


        if (!cus_id || !cus_phone || !cus_addr || !dated || !valid_until) {
            salert("Warning", "Please fill all required customer and quotation details.", "warning");
            return;
        }

        if (!country || !country_name || !ship_to_state || !ship_to_state_name) {
            salert("Warning", "Please fill all required country and state details.", "warning");
            return;
        }

        if (!ship_to_name || !ship_to_phone || !ship_to_addr) {
            salert("Warning", "Please fill all required shipping details.", "warning");
            return;
        }

        if ($("#qu_validity").val() === "") {
            salert("Warning", "Please fill the quotation validity.", "warning");
            return;
        }

        if ($("#quotation_date").val() === "") {
            salert("Warning", "Please fill the quotation date.", "warning");
            return;
        }

        const quotationData = {

            quotation_id: quotation_id,

            quotation_no: $("#quotation_number").val(),
            tally_quotation_no: $("#tally_quotation_no").val(),

            cus_name: $("#customer_name").val(),
            cus_phone: cus_phone,
            cus_addr: cus_addr,
            cus_id: cus_id,
            cus_gst: cus_gst,
            cus_pincode: cus_pincode,

            dated: $("#quotation_date").val(),
            valid_until: $("#qu_validity").val(),

            ship_to_name: ship_to_name,
            ship_to_phone: ship_to_phone,
            ship_to_addr: ship_to_addr,
            ship_to_gst: ship_to_gst,
            ship_to_pincode: ship_to_pincode,

            state: $("#state").val(),
            remark: $("#remark").val(),
            country: country,
            country_name: country_name,
            ship_to_state: ship_to_state,
            ship_to_state_name: ship_to_state_name,
            emp_id: current_user_id,

            items: JSON.stringify(items)

        };

        Swal.fire({
            title: "Submit For Approval?",
            text: "This quotation will be forwarded to the Production Head.",
            icon: "question",
            showCancelButton: true,
            confirmButtonText: "Submit",
            cancelButtonText: "Cancel"
        }).then(function (result) {

            if (!result.isConfirmed) return;

            const btn = $("#submit_quotation_btn");

            btn.prop("disabled", true);

            submit_quotation_for_approval(quotationData, btn);

        });

    });

    $("#approved_quotations_tbody").on("click", ".approve-quotation", function () {
        var quotation_id = $(this).data("quotation-id");

        console.log("View approved quotation with ID:", quotation_id);
        if (!quotation_id) {
            salert("Error", "Invalid quotation ID.", "error");
            return;
        }

        Swal.fire({
            title: "Approve Quotation?",
            text: "Are you sure you want to move this quotation to ready for dispatch/parcel stage?",
            icon: "question",
            showCancelButton: true,
            confirmButtonText: "Approve",
            cancelButtonText: "Cancel"
        }).then(function (result) {
            if (!result.isConfirmed) return;

            update_quotation_status(quotation_id);
        });

    });


});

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

function save_store_quotation_approval(quotation_id, emp_id) {

    $("#accept_quotation_btn").prop("disabled", true);

    $.ajax({
        url: "php/save_store_quotation_approval.php",
        type: "post",
        data: {
            quotation_id: quotation_id,
            emp_id: emp_id
        },
        dataType: "json",

        success: function (response) {

            if (response.status == "success") {

                salert("Quotation Accepted!", "Quotation accepted successfully.", "success");

                setTimeout(function () {
                    location.reload();
                }, 1000);

            } else {
                salert("Error", response.message, "error");
            }

        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to accept quotation.", "error");
        },

        complete: function () {
            $("#accept_quotation_btn").prop("disabled", false);
        }
    });

}

function insert_store_quotation_correction(quotation_data) {

    $("#request_corrections_quotation_btn").prop("disabled", true);

    $.ajax({

        url: "php/insert_store_quotation_correction.php",

        type: "post",

        data: quotation_data,

        dataType: "json",

        success: function (response) {

            if (response.status == "success") {

                Swal.fire({
                    title: "Submitted!",
                    text: response.message,
                    icon: "success"
                }).then(function () {

                    // Reload quotation list or navigate back
                    location.reload();

                });

            } else {

                salert("Error", response.message, "error");

            }

        },

        error: function (xhr) {
            console.log("HTTP Status:", xhr.status);
            console.log("PHP Response:", xhr.responseText);

            salert(
                "Error",
                xhr.responseJSON?.message || "Unable to submit Store correction. Check console.",
                "error"
            );
        },

        complete: function () {

            $("#request_corrections_quotation_btn").prop("disabled", false);

        }

    });

}

function update_quotation_status(quotation_id) {
    $.ajax({
        url: "php/update_quotation_status.php",
        type: "post",
        data: {
            quotation_id: quotation_id,
            emp_id: current_user_id
        },
        dataType: "json",
        success: function (response) {
            if (response.status == "success") {
                salert("Success", response.message, "success")
                setTimeout(function () {
                    location.reload();
                }, 1000);
            } else {
                salert("Error", response.message, "error");
            }
        },
        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", xhr.responseJSON?.message || "Unable to update quotation status.", "error");
        }
    });
}


function get_single_quotation(quotation_id) {

    $.ajax({
        url: "php/get_single_quotation.php",
        type: "post",
        data: {
            quotation_id: quotation_id
        },
        dataType: "json",

        success: function (response) {

            console.log(response);

            if (response.status == "success") {

                var quotation = response.quotation;
                var parts = response.parts;

                // Populate quotation details
                $("#quotation_number").val(quotation.quotation_no);
                $("#tally_qu_no").val(quotation.tally_quotation_no);

                $("#customer_name")
                    .val(quotation.cus_name)
                    .data("cus_id", quotation.cus_id)
                    .data("cus_gst", quotation.cus_gst);

                $("#customer_contact").val(quotation.cus_phone);
                $("#customer_address").val(quotation.cus_addr);
                $("#customer_gst").val(quotation.cus_gst);
                $("#customer_pincode").val(quotation.cus_pincode);
                $("#quotation_date").val(quotation.dated);
                $("#qu_validity").val(quotation.valid_until);

                $("#ship_to_cus_name").val(quotation.ship_to_name).data("cus_id", quotation.ship_to_cus_id);
                $("#ship_to_cus_contact").val(quotation.ship_to_phone);
                $("#ship_to_address").val(quotation.ship_to_addr);
                $("#ship_to_cus_gst").val(quotation.ship_to_gst);
                $("#ship_to_cus_pincode").val(quotation.ship_to_pincode);

                $("#quotation_remark").val(quotation.remark);
                $("#country").val(quotation.country).trigger("change");
                setTimeout(function () {
                    $("#ship_to_state").val(quotation.ship_to_state);
                }, 1000);


                $("#workflow_status").val(quotation.workflow_status || "draft");

                // Store quotation ID for updating later
                $("#accept_quotation_btn, #request_corrections_quotation_btn").data("quotation_id", quotation.quotation_id);

                // Clear existing parts
                $("#parts_list_tbody").empty();

                var sub_total = 0;
                var gst_total = 0;
                var total = 0;
                var discount_total = 0;
                var products = [];

                // Populate all quotation parts
                parts.forEach(function (part, index) {
                    if (part.quotation_part_qty <= 0) return;

                    products.push({
                        quotation_part_price: part.quotation_part_price,
                        quotation_part_qty: part.quotation_part_qty,
                        quotation_part_discount: part.quotation_part_discount,
                        quotation_part_gst: part.quotation_part_gst
                    });

                    var row = `
                        <tr data-part-id="${part.quotation_part_part_id}"
                            data-from_godown="${part.from_godown || ''}"
                            data-quotation-product-id="${part.quotation_part_id}">

                            <td>${index + 1}</td>

                            <td>
                                ${part.quotation_part_name}
                                <span class="text-muted">
                                    (${part.quotation_part_no})
                                </span>
                            </td>

                            <td>
                                <input type="number"
                                    class="form-control form-control-sm form_qty" readonly disabled
                                    value="${part.quotation_part_qty}">
                            </td>

                            <td>
                                <input type="number"
                                    class="form-control form-control-sm available_qty"
                                    
                                    min="0">
                            </td>

                            <td>
                                <input type="number"
                                    class="form-control form-control-sm pending_qty"
                                    value="${part.quotation_part_pending_qty ?? part.quotation_part_qty}"
                                    min="0">
                            </td>

                            <td>
                                <select class="form-select form-select-sm form_uom">
                                                    <option value="Nos" ${part.quotation_part_uom == "Nos" ? "selected" : ""}>Nos</option>
                                                    <option value="No" ${part.quotation_part_uom == "No" ? "selected" : ""}>No</option>
                                                    <option value="NUM" ${part.quotation_part_uom == "NUM" ? "selected" : ""}>NUM</option>
                                                    <option value="Pcs" ${part.quotation_part_uom == "Pcs" ? "selected" : ""}>Pcs</option>
                                                    <option value="Sets" ${part.quotation_part_uom == "Sets" ? "selected" : ""}>Sets</option>
                                                    <option value="Sheet" ${part.quotation_part_uom == "Sheet" ? "selected" : ""}>Sheet</option>
                                                    <option value="kgs" ${part.quotation_part_uom == "kgs" ? "selected" : ""}>kgs</option>
                                                    <option value="Ltr" ${part.quotation_part_uom == "Ltr" ? "selected" : ""}>Ltr</option>
                                                    <option value="mls" ${part.quotation_part_uom == "mls" ? "selected" : ""}>mls</option>
                                                    <option value="Mts" ${part.quotation_part_uom == "Mts" ? "selected" : ""}>Mts</option>
                                                    <option value="mtrs" ${part.quotation_part_uom == "mtrs" ? "selected" : ""}>mtrs</option>
                                                    <option value="mm" ${part.quotation_part_uom == "mm" ? "selected" : ""}>mm</option>
                                                    <option value="CUM" ${part.quotation_part_uom == "CUM" ? "selected" : ""}>CUM</option>
                                                </select>
                            </td>

                            <td><input type="text" class="form-control form-control-sm form_hsn" placeholder="HSN Code" value="${part.quotation_part_hsn}"></td>

                            <td>
                                <input type="number"
                                    class="form-control form-control-sm form_price"
                                    value="${part.quotation_part_price}">
                            </td>

                            <td class="form_gross">${parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0)}</td>

                            <td>
                                <input type="number"
                                    class="form-control form-control-sm form_discount" readonly disabled
                                    value="${part.quotation_part_discount}">
                            </td>

                            <td>
                                <select class="form-select form-select-sm form_gst">
                                    <option value="0%" ${part.quotation_part_gst == "0%" ? "selected" : ""}>0%</option>
                                    <option value="5" ${part.quotation_part_gst == "5" ? "selected" : ""}>5%</option>
                                    <option value="18" ${part.quotation_part_gst == "18" ? "selected" : ""}>18%</option>
                                    <option value="40" ${part.quotation_part_gst == "40" ? "selected" : ""}>40%</option>
                                </select>
                            </td>

                            <td class="form_net_total">${parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0) * (1 - parseFloat(part.quotation_part_discount || 0) / 100) * (1 + parseFloat(part.quotation_part_gst || 0) / 100)}</td>


                        </tr>
                    `;

                    $("#parts_list_tbody").append(row);

                    sub_total += parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0);
                    discount_total += parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0) * (parseFloat(part.quotation_part_discount || 0) / 100);
                    gst_total += parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0) * (1 - parseFloat(part.quotation_part_discount || 0) / 100) * (parseFloat(part.quotation_part_gst || 0) / 100);
                    total += parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0) * (1 - parseFloat(part.quotation_part_discount || 0) / 100) * (1 + parseFloat(part.quotation_part_gst || 0) / 100);

                });

                $("#subtotal_text").text(formatINR(sub_total));
                $("#discount_text").text(formatINR(discount_total));
                $("#gst_text").html(calculateGST1(products, quotation.state).html);
                $("#grand_total_text").text(formatINR(total));

            } else {

                salert("Error", response.message, "error");

            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch quotation details.", "error");
        }
    });
}

function get_store_quotation() {

    $.ajax({
        url: "php/get_store_quotation.php",
        type: "get",
        data: {},
        dataType: "json",
        success: function (response) {


            if (response.length > 0) {
                // Handle the retrieved quotations here
                console.log(response);

                var quotations = response;

                var quotationsTable = $("#quotations_tbody");
                quotationsTable.empty();
                var count = 1;
                quotations.forEach(function (quotation) {
                    var row = `<tr>
                        <td>${count}</td>
                        <td>${quotation.quotation_no} ${quotation.parent_quotation_no ? `<br><small class="badge bg-info text-dark">Parent: ${quotation.parent_quotation_no}</small>` : ''}</td>
                        <td>${quotation.cus_name} - <strong class="text-primary">${quotation.cus_phone}</strong></td>
                        <td>${quotation.state}</td>
                        <td>${quotation.created_at} <span class="small badge bg-secondary">By: ${quotation.employee_name}</span></td>
                        <td>${quotation.status}</td>
                        <td>
                            <button class="btn btn-primary btn-sm view-quotation" data-quotation-id="${quotation.quotation_id}"><i class="fa fa-eye"></i></button>
                            <button class="btn btn-secondary btn-sm edit-quotation ${quotation.current_approval_level == 'store' ? '' : 'd-none'}" data-quotation-id="${quotation.quotation_id}"><i class="fa fa-edit"></i></button>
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

function get_payment_approved_quotation() {

    $.ajax({
        url: "php/get_payment_approved_quotation.php",
        type: "get",
        data: { emp_id: $("#emp_id").val() },
        dataType: "json",
        success: function (response) {


            if (response.status === "success" && response.data.length > 0) {
                // Handle the retrieved quotations here
                console.log(response);

                var quotations = response.data;

                var quotationsTable = $("#approved_quotations_tbody");
                quotationsTable.empty();
                var count = 1;
                quotations.forEach(function (quotation) {
                    var row = `<tr>
                        <td>${count}</td>
                        <td>${quotation.quotation_no} ${quotation.parent_quotation_no ? `<br><small class="badge bg-info text-dark">Parent: ${quotation.parent_quotation_no}</small>` : ''}</td>
                        <td>${quotation.cus_name} - <strong class="text-primary">${quotation.cus_phone}</strong></td>
                        <td>${quotation.state}</td>
                        <td>${quotation.created_at} <span class="small badge bg-secondary">By: ${quotation.employee_name}</span></td>
                        <td>${quotation.section_status} <span class="badge bg-success">Payment Approved</span></td>
                        <td>
                            <button class="btn btn-primary btn-sm view-quotation" data-quotation-id="${quotation.quotation_id}"><i class="fa fa-eye"></i></button>
                            <button class="btn btn-success btn-sm approve-quotation" title="Approve this quotation for ready to dispatch and further processing" data-quotation-id="${quotation.quotation_id}"><i class="fa fa-check-circle"></i></button>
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

function cancel_quotation(quotation_id) {

    $.ajax({
        url: "php/cancel_quotation.php",
        type: "post",
        data: { quotation_id: quotation_id },
        dataType: "json",
        success: function (response) {

            if (response.status == "success") {
                salert("Success", "Quotation has been cancelled.", "success").then(() => {
                    location.reload();
                });
            } else {
                salert("Error", response.message, "error");
            }

        },
        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to cancel quotation.", "error");
        }
    });

}

function submit_quotation_for_approval(quotationData, btn) {
    $.ajax({

        url: "php/submit_quotation_for_approval.php",

        type: "POST",

        data: quotationData,

        dataType: "json",

        success: function (response) {

            if (response.status === "success") {

                salert(
                    "Submitted!",
                    response.message,
                    "success"
                ).then(function () {

                    window.location.href = "quotations.html";

                });

            } else {

                btn.prop("disabled", false);

                salert(
                    "Error",
                    response.message,
                    "error"
                );

            }

        },

        error: function (xhr) {

            console.log(xhr.responseText);

            btn.prop("disabled", false);

            salert(
                "Error",
                "Unable to submit quotation.",
                "error"
            );

        }

    });
}


// function get_quotation_no() {

//     $.ajax({
//         url: "php/get_quotation_no.php",
//         type: "get",
//         dataType: "json",
//         success: function (response) {

//             if (response.status == "success") {

//                 $("#quotation_number").val(response.quotation_no);

//             } else {

//                 salert("Error", "Unable to generate quotation number", "error");

//             }

//         },
//         error: function (xhr) {
//             console.log(xhr.responseText);
//         }
//     });

// }

function get_country_list() {
    $.ajax({
        url: "php/get_countries.php",
        type: "POST",
        dataType: "json",

        success: function (response) {

            if (!response.status) {
                salert("Error", response.message, "error");
                return;
            }

            let countries = response.data;

            $("#country").empty();

            $("#country").html(
                '<option value="">Select country</option>'
            );

            if (countries.length === 0) {
                $("#country").html(`
                        <option value="">Select country</option>
                    `);
                return;
            }

            countries.forEach(function (country, index) {

                let escapedCountry =
                    $("<div>").text(country.country).html();

                if (country.status === "Active") {
                    $("#country").append(`
                        <option value="${country.country_id}" data-country="${$("<div>").text(country.country).html()}">
                            ${escapedCountry}
                        </option>
                    `);
                }
            });
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch countries.", "error");
        }
    });
}

function get_states(country_id) {


    $.ajax({
        url: "php/get_states.php",
        type: "POST",
        data: {
            country_id: country_id
        },
        dataType: "json",

        success: function (response) {

            if (!response.status) {
                salert("Error", response.message, "error");
                return;
            }

            let states = response.data;

            $("#ship_to_state").empty();

            $("#ship_to_state").html(
                '<option value="">Select state</option>'
            );

            if (states.length === 0) {

                $("#ship_to_state").html(`
                        <option value="">Select state</option>
                    `);

                return;
            }

            states.forEach(function (state, index) {

                if (state.status !== "Active") {
                    return;
                }

                $("#ship_to_state").append(`
                        <option value="${state.state_id}" data-state="${$("<div>").text(state.state).html()}">
                            ${$("<div>").text(state.state).html()}
                        </option>
                    `);

            });

        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch states.", "error");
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