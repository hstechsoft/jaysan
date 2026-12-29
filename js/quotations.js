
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
    get_quotation_no();
    get_employee_quotation(current_user_id);
    get_country_list();
    get_all_internal_godown1();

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
                        url: "php/get_part_name_auto_quotation.php",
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

    $("#add_parts_btn").on("click", function () {
        var part_id = $("#parts").data("part_id");
        var part_no = $("#parts").data("part_no");
        var gstrate = $("#parts").data("gstrate");
        var hsn_code = $("#parts").data("hsn_code");
        var baseunits = $("#parts").data("baseunits");
        var part_name = $("#parts").val();
        var from_godown = $("#from_godown").val();
        if (from_godown === "") {
            salert('warning',"Please select a godown before adding parts.", 'Warning');
            return;
        }
        if (!part_id) {
            salert('warning', "Please select a valid part before adding.", 'Warning');
            return;
        }
        console.log("Part ID: " + part_id + ", Part No: " + part_no);

        if ($("#parts_list_tbody tr").prop("id") === "empty_parts_row") {
            $("#parts_list_tbody").empty();
        }
        var s_no = $("#parts_list_tbody tr").length + 1;


        $("#parts_list_tbody").append(`<tr data-from_godown="${from_godown}" data-part-id="${part_id}">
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
                            <td colspan="11" class="text-center text-muted py-4">No parts added yet.</td>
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
        row.find(".form_net_total").text(net_total.toFixed(2));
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

    $("#save_draft_btn").on("click", function () {
        var quotation_no = $("#quotation_number").val();

        if (!quotation_no) {
            Swal.fire("Error", "Quotation number is missing.", "error");
            return;
        }

        var items = [];

        $("#parts_list_tbody tr").each(function () {

            var row = $(this);

            var production_action = row.data("production-action");
            var part_id = row.data("part-id");
            var from_godown = row.data("from_godown");
            var part_name = row.find("td:eq(1)").clone().children().remove().end().text().trim();
            var part_no = row.find("td:eq(1) span").text().replace(/[()]/g, "").trim();

            var qty = row.find(".form_qty").val();
            var uom = row.find(".form_uom").val();
            var gst = row.find(".form_gst").val();
            var price = row.find(".form_price").val();
            var discount = row.find(".form_discount").val();
            var hsn = row.find(".form_hsn").val();

            if (!part_id || !qty || Number(qty) <= 0 || !from_godown) {
                items = [];
                return false;
            }
            if (production_action === "removed") {
                items = [];
                return false;
            }

            items.push({
                part_id: part_id,
                part_name: part_name,
                part_no: part_no,
                qty: qty,
                uom: uom,
                gst: gst,
                price: price || 0,
                discount: discount || 0,
                hsn: hsn,
                from_godown: from_godown
            });

        });

        if (items.length === 0) {
            salert("Warning", "Please add at least one valid part with quantity and from godown before submitting or check if any part was removed from the list.", "warning");
            return;
        }

        var cus_id = $("#customer_name").data("cus_id") || "";
        var cus_phone = $("#customer_contact").val() || "";
        var cus_addr = $("#customer_address").val() || "";
        var cus_gst = $("#customer_gst").val() || "";
        var cus_pincode = $("#customer_pincode").val() || "";
        var dated = $("#quotation_date").val();
        var valid_until = $("#qu_validity").val();
        var ship_to_cus_id = $("#ship_to_cus_name").data("cus_id") || "";
        var ship_to_name = $("#ship_to_cus_name").val() || "";
        var ship_to_phone = $("#ship_to_cus_contact").val() || "";
        var ship_to_addr = $("#ship_to_address").val() || "";
        var ship_to_gst = $("#ship_to_cus_gst").val() || "";
        var ship_to_pincode = $("#ship_to_cus_pincode").val() || "";

        var country = $("#country").val() || "";
        var ship_to_state = $("#ship_to_state").val() || "";
        var country_name = $("#country option:selected").data("country") || "";
        var ship_to_state_name = $("#ship_to_state option:selected").data("state") || "";

        var total_amount = $("#grand_total_text").text() || 0;
        total_amount = total_amount.replace("₹", "");
        total_amount = total_amount.replace(",", "");
        total_amount = parseFloat(total_amount) || 0;

        if (!cus_id || !cus_phone || !cus_addr || !dated || !valid_until) {
            salert("Warning", "Please fill all required customer and quotation details.", "warning");
            return;
        }

        if (!ship_to_cus_id || !ship_to_name || !ship_to_phone || !ship_to_addr) {
            salert("Warning", "Please fill all required shipping details.", "warning");
            return;
        }

        if (!country || !ship_to_state) {
            salert("Warning", "Please select country and state for shipping.", "warning");
            return;
        }

        var quotation_data = {
            quotation_no: quotation_no,
            tally_quotation_no: $("#tally_qu_no").val(),
            cus_name: $("#customer_name").val(),
            cus_phone: cus_phone,
            cus_addr: cus_addr,
            cus_id: cus_id,
            cus_gst: cus_gst,
            cus_pincode: cus_pincode,
            dated: dated,
            valid_until: valid_until,

            ship_to_cus_id: ship_to_cus_id,
            ship_to_name: ship_to_name,
            ship_to_phone: ship_to_phone,
            ship_to_addr: ship_to_addr,
            ship_to_gst: ship_to_gst,
            ship_to_pincode: ship_to_pincode,
            total_amount: total_amount,
            state: $("#state").val() || "",
            country: country,
            ship_to_state: ship_to_state,
            country_name: country_name,
            ship_to_state_name: ship_to_state_name,
            remark: $("#quotation_remark").val() || "",
            items: JSON.stringify(items),
            emp_id: current_user_id,
        };

        // Call the function to save the quotation draft with the prepared data.
        save_quotation_draft(quotation_data);
    });

    $("#update_draft_btn").on("click", function () {
        var quotation_no = $("#quotation_number").val();
        var quotation_id = $("#update_draft_btn").data("quotation_id");

        if (!quotation_no) {
            Swal.fire("Error", "Quotation number is missing.", "error");
            return;
        }

        var items = [];

        $("#parts_list_tbody tr").each(function () {

            var row = $(this);

            var part_id = row.data("part-id");
            var from_godown = row.data("from_godown");
            var part_name = row.find("td:eq(1)").clone().children().remove().end().text().trim();
            var part_no = row.find("td:eq(1) span").text().replace(/[()]/g, "").trim();

            var qty = row.find(".form_qty").val();
            var uom = row.find(".form_uom").val();
            var gst = row.find(".form_gst").val();
            var price = row.find(".form_price").val();
            var discount = row.find(".form_discount").val();
            var hsn = row.find(".form_hsn").val();

            if (!part_id || !qty || Number(qty) <= 0 || !from_godown) {
                items = [];
                return false;
            }

            items.push({
                part_id: part_id,
                part_name: part_name,
                part_no: part_no,
                qty: qty,
                uom: uom,
                gst: gst,
                price: price || 0,
                discount: discount || 0,
                hsn: hsn,
                from_godown: from_godown
            });

        });

        if (items.length === 0) {
            salert("Warning", "Please add at least one valid part with quantity and from godown.", "warning");
            return;
            return;
        }

        var cus_id = $("#customer_name").data("cus_id") || "";
        var cus_phone = $("#customer_contact").val() || "";
        var cus_addr = $("#customer_address").val() || "";
        var cus_gst = $("#customer_gst").val() || "";
        var cus_pincode = $("#customer_pincode").val() || "";
        var dated = $("#quotation_date").val();
        var valid_until = $("#qu_validity").val();
        var ship_to_name = $("#ship_to_cus_name").val() || "";
        var ship_to_phone = $("#ship_to_cus_contact").val() || "";
        var ship_to_addr = $("#ship_to_address").val() || "";
        var ship_to_cus_id = $("#ship_to_cus_name").data("cus_id") || 0;
        var ship_to_gst = $("#ship_to_cus_gst").val() || "";
        var ship_to_pincode = $("#ship_to_cus_pincode").val() || "";

        var country = $("#country").val() || 0;
        var country_name = $("#country option:selected").data("country") || "";
        var ship_to_state = $("#ship_to_state").val() || 0;
        var ship_to_state_name = $("#ship_to_state option:selected").data("state") || "";

        var total_amount = $("#grand_total_text").text() || 0;
        total_amount = total_amount.replace("₹", "");
        total_amount = total_amount.replace(",", "");
        total_amount = parseFloat(total_amount) || 0;

        if (!cus_id || !cus_phone || !cus_addr || !dated || !valid_until) {
            salert("Warning", "Please fill all required customer and quotation details.", "warning");
            return;
        }
        if (!quotation_id) {
            salert("Warning", "Quotation ID is missing.", "warning");
            return;
        }
        if (!country || !country_name || !ship_to_state || !ship_to_state_name) {
            salert("Warning", "Please fill all required shipping state and country details.", "warning");
            return;
        }

        if (!ship_to_cus_id || !ship_to_name || !ship_to_phone || !ship_to_addr) {
            salert("Warning", "Please fill all required shipping details.", "warning");
            return;
        }

        var quotation_data = {
            quotation_no: quotation_no,
            tally_quotation_no: $("#tally_qu_no").val(),
            cus_name: $("#customer_name").val(),
            cus_phone: cus_phone,
            cus_addr: cus_addr,
            cus_gst: cus_gst,
            cus_pincode: cus_pincode,
            cus_id: cus_id,
            dated: dated,
            valid_until: valid_until,
            ship_to_cus_id: ship_to_cus_id,
            ship_to_name: ship_to_name,
            ship_to_phone: ship_to_phone,
            ship_to_addr: ship_to_addr,
            ship_to_gst: ship_to_gst,
            ship_to_pincode: ship_to_pincode,
            country: country,
            country_name: country_name,
            ship_to_state: ship_to_state,
            ship_to_state_name: ship_to_state_name,
            total_amount: total_amount,
            state: $("#state").val() || "",
            remark: $("#quotation_remark").val() || "",
            items: JSON.stringify(items),
            emp_id: current_user_id,
            quotation_id: quotation_id
        };

        // Call the function to save the quotation draft with the prepared data.
        update_quotation_draft(quotation_data);
    });

    $("#quotations_tbody").on("click", ".edit-quotation", function () {
        var quotation_id = $(this).data("quotation-id") || 0;
        var workflow_status = $(this).data("workflow-status");

        if (quotation_id <= 0) {
            salert("Warning", "Quotation ID is missing.", "warning");
            return;
        }
        if (workflow_status !== "draft" && workflow_status !== "pending_employee_production_review" && workflow_status !== "pending_employee_store_review") {
            Swal.fire({
                title: "Warning",
                text: "Quotation is in " + workflow_status + " status. if you want to edit it, it will move back to draft status.",
                icon: "warning",
                confirmButtonText: "OK, move it to draft"
            }).then((result) => {
                if (result.isConfirmed) {
                    update_quotation_status_sales(quotation_id);
                }
            });
        }
        else {
            get_single_quotation(quotation_id);
        }
    });

    $("#cancel_quotation_btn").on("click", function () {
        var quotation_id = $(this).data("quotation_id") || 0;

        if (quotation_id > 0) {
            Swal.fire({
                title: "Are you sure you want to cancel this quotation? ",
                text: "Unapproved payment will be deleted if you cancel this quotation. and the approved payment will be added to advance.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Yes, cancel it!",
                cancelButtonText: "No"
            }).then((result) => {
                if (result.isConfirmed) {
                    cancel_quotation(quotation_id);
                }
            });
        } else {
            salert("Warning", "Quotation ID is missing.", "warning");
        }
    });

    $("#quotations_tbody").on("click", ".cancel-quotation", function () {
        var quotation_id = $(this).data("quotation-id") || 0;

        if (quotation_id > 0) {
            Swal.fire({
                title: "Are you sure you want to cancel this quotation? ",
                text: "Unapproved payment will be deleted if you cancel this quotation. and the approved payment will be added to advance.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Yes, cancel it!",
                cancelButtonText: "No"
            }).then((result) => {
                if (result.isConfirmed) {
                    cancel_quotation(quotation_id);
                }
            });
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

    $("#submit_quotation_btn").on("click", function () {

        const items = [];

        $("#parts_list_tbody tr").each(function () {

            const row = $(this);

            const part_id = row.data("part-id");
            const from_godown = row.data("from_godown");

            if (!part_id || !from_godown) return;

            const pendingQty = parseFloat(
                row.find(".pending_qtyyy").text().replace("Pending:", "").trim()
            ) || 0;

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
                pending_qty: pendingQty,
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
        var cus_gst = $("#customer_gst").val() || "";
        var cus_pincode = $("#customer_pincode").val() || "";
        var dated = $("#quotation_date").val();
        var valid_until = $("#qu_validity").val();
        var ship_to_name = $("#ship_to_cus_name").val() || "";
        var ship_to_phone = $("#ship_to_cus_contact").val() || "";
        var ship_to_addr = $("#ship_to_address").val() || "";
        var ship_to_cus_id = $("#ship_to_cus_name").data("cus_id") || 0;
        var ship_to_gst = $("#ship_to_cus_gst").val() || "";
        var ship_to_pincode = $("#ship_to_cus_pincode").val() || "";

        var country = $("#country").val() || "";
        var country_name = $("#country option:selected").data("country") || "";
        var ship_to_state = $("#ship_to_state").val() || "";
        var ship_to_state_name = $("#ship_to_state option:selected").data("state") || "";

        var total_amount = $("#grand_total_text").text() || 0;
        total_amount = total_amount.replace("₹", "");
        total_amount = total_amount.replace(",", "");
        total_amount = parseFloat(total_amount) || 0;

        if (!cus_id || !cus_phone || !cus_addr || !dated || !valid_until) {
            salert("Warning", "Please fill all required customer and quotation details.", "warning");
            return;
        }

        if (!ship_to_cus_id || !ship_to_name || !ship_to_phone || !ship_to_addr) {
            salert("Warning", "Please fill all required shipping details.", "warning");
            return;
        }

        if (!country || !country_name || !ship_to_state || !ship_to_state_name) {
            salert("Warning", "Please fill all required country and state details.", "warning");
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
            cus_gst: cus_gst,
            cus_pincode: cus_pincode,
            cus_id: cus_id,

            dated: $("#quotation_date").val(),
            valid_until: $("#qu_validity").val(),

            ship_to_cus_id: ship_to_cus_id,
            ship_to_name: ship_to_name,
            ship_to_phone: ship_to_phone,
            ship_to_addr: ship_to_addr,
            ship_to_gst: ship_to_gst,
            ship_to_pincode: ship_to_pincode,

            total_amount: total_amount,

            country: country,
            country_name: country_name,
            ship_to_state: ship_to_state,
            ship_to_state_name: ship_to_state_name,
            state: $("#state").val(),
            remark: $("#remark").val(),
            emp_id: current_user_id,

            items: JSON.stringify(items)

        };

        console.log(items);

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

    $("#quotations_tbody").on('click', '.add-payment', function () {
        var qid = $(this).data("quotation-id");
        var cus_id = $(this).data("cus-id");
        var total_amount = $(this).data("total-amount");

        $("#quotation_pay").modal("show");
        $("#payment_add_btn").data("qid", qid);
        $("#payment_add_btn").data("cus-id", cus_id);
        $("#payment_add_btn").data("total-amount", total_amount);
        get_customer_advance(cus_id);
        get_banks();
        get_quotation_payment(qid);


    });

    $("#advance_payment_tbody").on("dblclick", "tr", function () {

        var utr_no = $(this).find("td").eq(1).text();
        var amt = $(this).find("td").eq(2).text();
        var ref_no = $(this).data("ref_no");
        var payment_date = $(this).data("payment_date");
        var advance_id = $(this).data("advance_id");
        var payment_id = $(this).data("payment_id");
        var bank_id = $(this).data("bank_id");



        var total_balance_amt = $("#quotation_balance").text().replace(/[₹,\s]/g, "");
        var amt_enter = 0;

        console.log({
            utr_no: utr_no,
            amt: amt,
            ref_no: ref_no,
            payment_date: payment_date,
            advance_id: advance_id,
            payment_id: payment_id,
            bank_id: bank_id,
            total_balance_amt: total_balance_amt
        });

        if (parseFloat(total_balance_amt) <= 0) {
            salert("Warning", "The quotation has no remaining balance.", 'warning');
            return;
        }
        if (parseFloat(total_balance_amt) <= parseFloat(amt) && parseFloat(total_balance_amt) > 0) {
            amt_enter = parseFloat(total_balance_amt);
        }
        else if (parseFloat(total_balance_amt) > 0 && parseFloat(total_balance_amt) > parseFloat(amt)) {
            amt_enter = parseFloat(amt);
        }
        else {
            amt_enter = parseFloat(amt);
        }
        console.log(amt_enter);

        $("#amount").val(amt_enter).prop("disabled", true);
        $("#amount").data({ "advance_id": advance_id, "payment_id": payment_id });
        $("#payment_date").val(payment_date);
        $("#godown_bank").val(bank_id);
        $("#ref_no").val(ref_no);
        $("#utr_no").val(utr_no);
        $("#bank_id").val(bank_id);

    });

    $("#amount").on("input change", function () {

        var totalQuotation = parseFloat(
            $("#total_quotation_amount").text().replace(/[₹,\s]/g, "")
        ) || 0;

        var totalPaid = parseFloat(
            $("#total_paid_amount").text().replace(/[₹,\s]/g, "")
        ) || 0;

        var amount = parseFloat($(this).val()) || 0;

        // Balance before new payment
        var balance = totalQuotation - totalPaid;

        // Amount applied to quotation
        var paymentToQuotation = Math.min(amount, Math.max(balance, 0));

        // Excess amount treated as advance
        var paymentExcessAdvance = Math.max(amount - paymentToQuotation, 0);

        // Final quotation balance
        var remainingBalance = Math.max(balance - amount, 0);

        // Display remaining balance
        $("#quotation_balance").text(
            formatINRw(remainingBalance)
        );

        // Store calculated values for submission
        $("#amount").data("payment_to_quotation", paymentToQuotation);
        $("#amount").data("excess_advance", paymentExcessAdvance);

        console.log({
            totalQuotation: totalQuotation,
            totalPaid: totalPaid,
            balanceBeforePayment: balance,
            newPayment: amount,
            paymentToQuotation: paymentToQuotation,
            excessAdvance: paymentExcessAdvance,
            remainingBalance: remainingBalance
        });

    });

    $('#payment_add_btn').on('click', function () {
        var qid = $(this).data("qid");
        var cus_id = $(this).data("cus-id");
        var advance_id = $("#amount").data("advance_id");
        var payment_id = $("#amount").data("payment_id");
        var bank_id = $('#godown_bank').val();
        if (!bank_id) {
            salert('Warning', "Please select a bank", "warning");
            return;
        }
        if (advance_id !== undefined && advance_id !== 'null' && advance_id !== "" && payment_id !== undefined && payment_id !== 'null' && payment_id !== "") {
            console.log(cus_id);

            insert_quotation_payment_advance(payment_id, advance_id, $('#amount').val(), qid, cus_id);
        }
        else {
            insert_quotation_payment(qid, $('#amount').val(), $('#payment_date').val(), $('#ref_no').val(), $('#utr_no').val(), bank_id);
        }
    });

    $('#payment_table').on("click", ".delete_payment, .delete_advance", function () {
        var qid = $(this).val()
        var payment_id = $(this).data("payment_id");
        var advance_id = $(this).data("advance_id");

        console.log($(this).val());
        console.log(payment_id);
        console.log(advance_id);

        Swal.fire({
            title: "Are you sure?",
            text: "Once deleted, you will not be able to recover this data!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, delete it!",
            cancelButtonText: "No, cancel!",
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {

                {
                    if (payment_id) {
                        na_delete_sales_pay(payment_id, qid, $("#payment_add_btn").data("cus-id"))

                    }
                    else if (advance_id) {
                        delete_sales_pay(advance_id, qid, $("#payment_add_btn").data("cus-id"));
                    }
                }

            }
        });





    });

    $("#quotations_tbody").on("click", ".dcf_btn", function () {
        var qid = $(this).val();
        var cus_id = $(this).data("cus_id");
        console.log("Quotation ID:", qid);
        console.log("Customer ID:", cus_id);
        if (!qid || !cus_id) {
            salert('Warning', "Invalid quotation or customer ID", "warning");
            return;
        }
        window.open("dispatch_clearance_form.html?quotation_id=" + qid + "&cus_id=" + cus_id, "_blank");

    });

    $("#quotations_tbody").on("click", ".move-to-store", function () {
        var qid = $(this).data("quotation-id");
        console.log("Quotation ID:", qid);
        if (!qid) {
            salert('Warning', "Invalid quotation or customer ID", "warning");
            return;
        }

        Swal.fire({
            title: "Do you want to move this quotation to the store?",
            text: "You cann't undo, editing this action later will not be possible.",
            icon: "question",
            showCancelButton: true,
            confirmButtonText: "Yes, move it!",
            cancelButtonText: "No, cancel!",
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                update_quotation_status_to_store(qid);
            }
        });
    });

    $("#approval_level").on("change", function () {
        get_employee_quotation(current_user_id);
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

    console.log("Grand Total before rounding: " + grand_total);
    grand_total = Math.round(grand_total);
    // grand_total = Math.ceil(grand_total);  // Always rounds up
    // grand_total = Math.floor(grand_total); // Always rounds down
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

function formatINRw(amount) {
    return Number(amount || 0).toLocaleString("en-IN", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function getProductCorrections(productId, corrections) {

    if (!corrections || !corrections.changes) {
        return {};
    }

    var result = {};

    corrections.changes.forEach(function (change) {

        if (Number(change.quotation_product_id) === Number(productId)) {
            result[change.field_name] = change;
        }

    });

    return result;
}

function correctionValueHtml(field, originalValue, proposedValue) {

    return `
        <div class="small text-secondary">
            Original: <del>${originalValue ?? '-'}</del>
        </div>

        <div class="small text-success fw-bold">
            Proposed: ${proposedValue ?? '-'}
        </div>
    `;
}

function getCorrectionBadge(action) {

    if (action === "added") {
        return `<span class="badge bg-success">NEW PRODUCT</span>`;
    }

    if (action === "removed") {
        return `<span class="badge bg-danger">REMOVAL PROPOSED</span>`;
    }

    if (action === "modified") {
        return `<span class="badge bg-warning text-dark">MODIFIED</span>`;
    }

    return "";
}

function showQuotationCorrectionInfo(quotation, corrections) {

    $("#correction_info").removeClass("d-none");

    var level = quotation.workflow_status ===
        "pending_employee_production_review"
        ? "Production Head"
        : "Store";

    $("#correction_message").text(
        "This quotation has been returned by " + level +
        ". Please review the proposed changes."
    );

    $("#correction_revision").text(
        "Revision " + corrections.revision_no
    );

    var remark = quotation.workflow_status ===
        "pending_employee_production_review"
        ? quotation.pro_head_remark
        : quotation.store_remark;

    $("#correction_remark").text(remark || "No remark provided.");

}



function renderQuotationProducts(parts, corrections, isCorrection, workflowStatus) {

    var tbody = $("#parts_list_tbody");

    tbody.empty();

    console.log(isCorrection);

    parts.forEach(function (part, index) {

        var productId = Number(part.id || part.quotation_part_id);

        var isProductionReview =
            workflowStatus === "pending_employee_production_review";

        var isStoreReview =
            workflowStatus === "pending_employee_store_review";

        // Use the correct action based on the review stage
        var action = isProductionReview
            ? (part.production_action || "unchanged")
            : isStoreReview
                ? (part.store_action || "unchanged")
                : (part.production_action || part.store_action || "unchanged");

        var changes = getProductCorrections(
            productId,
            corrections
        );

        // Default values
        var qty = part.qty;
        var availableQty = null;
        var pendingQty = null;

        var price = part.price;
        var discount = part.discount;
        var gst = part.gst;
        var hsn = part.hsn;
        var uom = part.uom;

        // =====================================
        // PRODUCTION HEAD REVIEW
        // =====================================

        if (isProductionReview == true) {

            if (action !== "unchanged") {

                qty = part.pro_head_qty ?? part.qty;
                price = part.pro_head_price ?? part.price;
                discount = part.pro_head_discount ?? part.discount;
                gst = part.pro_head_gst ?? part.gst;
                hsn = part.pro_head_hsn ?? part.hsn;
                uom = part.pro_head_uom ?? part.uom;

            }

        }

        // =====================================
        // STORE REVIEW
        // =====================================

        else if (isStoreReview == true) {

            if (action !== "unchanged") {

                // Store quantity represents available quantity
                qty = part.store_qty ?? part.available_qty ?? part.qty;

                availableQty = part.available_qty ?? 0;
                pendingQty = part.pending_qty ?? 0;

                price = part.store_price ?? part.price;
                discount = part.store_discount ?? part.discount;
                gst = part.store_gst ?? part.gst;
                hsn = part.store_hsn ?? part.hsn;
                uom = part.store_uom ?? part.uom;

            } else {

                // No Store correction: show the original/effective quantity
                qty = part.pro_head_qty ?? part.qty;

                availableQty = part.available_qty ?? 0;
                pendingQty = part.pending_qty ?? 0;

                price = part.pro_head_price ?? part.price;
                discount = part.pro_head_discount ?? part.discount;
                gst = part.pro_head_gst ?? part.gst;
                hsn = part.pro_head_hsn ?? part.hsn;
                uom = part.pro_head_uom ?? part.uom;

            }

        }

        var partName = part.part_name || part.quotation_part_name || "";
        var partNo = part.part_no || part.quotation_part_no || "";

        var gross = Number(qty) * Number(price);

        var net = gross - (gross * Number(discount) / 100);

        var badge = isCorrection
            ? getCorrectionBadge(action)
            : "";

        var rowClass = action === "removed"
            ? "table-danger"
            : action === "added"
                ? "table-success"
                : "";

        // =====================================
        // FIELD COMPARISON
        // =====================================

        function comparison(field) {

            if (!isCorrection || !changes[field]) {

                return {
                    html: "",
                    className: ""
                };

            }

            return {

                html: changes[field].old_value !== null ? `
                    <div class="small text-secondary mt-1">
                        <del>Old: ${changes[field].old_value ?? '-'}</del>
                    </div>
                ` : "",

                className: changes[field].old_value !== null
                    ? "table-warning"
                    : ""

            };

        }

        var qtyComparison = comparison("qty");
        var uomComparison = comparison("uom");
        var hsnComparison = comparison("hsn");
        var priceComparison = comparison("price");
        var discountComparison = comparison("discount");
        var gstComparison = comparison("gst");

        // =====================================
        // STORE ALLOCATION DISPLAY
        // =====================================

        var storeAllocationHtml = "";

        if (isStoreReview) {

            storeAllocationHtml = `
                <div class="small mt-1">
                    <span class="text-success">
                        Store Available: ${availableQty}
                    </span>
                    <br>
                    <span class="text-warning pending_qtyyy">
                        Pending: ${pendingQty}
                    </span>
                </div>
            `;

        }

        // =====================================
        // PRODUCT ROW
        // =====================================

        var row = `

            <tr
                class="${rowClass}"
                data-from_godown="${from_godown}"
                data-part-id="${part.part_id}"
                data-quotation-product-id="${productId}"
                data-production-action="${part.production_action || 'unchanged'}"
                data-store-action="${part.store_action || 'unchanged'}"
            >

                <td>${index + 1}</td>

                <td>
                    ${partName}
                    <small>(${partNo})</small>

                    <div class="mt-1">
                        ${badge}
                    </div>
                </td>

                <td class="${qtyComparison.className}">
                    <input type="number"
                        class="form-control form-control-sm form_qty"
                        value="${availableQty ?? qty}"
                        min="0"
                        ${action === "removed" ? "disabled" : ""}
                    >
                    ${qtyComparison.html}
                    ${storeAllocationHtml}
                </td>

                <td class="${uomComparison.className}">
                    <select class="form-select form-select-sm form_uom"
                        ${action === "removed" ? "disabled" : ""}>
                        <option value="Nos" ${uom === "Nos" ? "selected" : ""}>Nos</option>
                        <option value="No" ${uom === "No" ? "selected" : ""}>No</option>
                        <option value="NUM" ${uom === "NUM" ? "selected" : ""}>NUM</option>
                        <option value="Pcs" ${uom === "Pcs" ? "selected" : ""}>Pcs</option>
                        <option value="Sets" ${uom === "Sets" ? "selected" : ""}>Sets</option>
                        <option value="Sheet" ${uom === "Sheet" ? "selected" : ""}>Sheet</option>
                        <option value="kgs" ${uom === "kgs" ? "selected" : ""}>kgs</option>
                        <option value="Ltr" ${uom === "Ltr" ? "selected" : ""}>Ltr</option>
                        <option value="mls" ${uom === "mls" ? "selected" : ""}>mls</option>
                        <option value="Mts" ${uom === "Mts" ? "selected" : ""}>Mts</option>
                        <option value="mtrs" ${uom === "mtrs" ? "selected" : ""}>mtrs</option>
                        <option value="mm" ${uom === "mm" ? "selected" : ""}>mm</option>
                        <option value="CUM" ${uom === "CUM" ? "selected" : ""}>CUM</option>
                    </select>
                    ${uomComparison.html}
                </td>

                <td class="${hsnComparison.className}">
                    <input type="text"
                        class="form-control form-control-sm form_hsn"
                        value="${hsn || ''}"
                        ${action === "removed" ? "disabled" : ""}
                    >
                    ${hsnComparison.html}
                </td>

                <td class="${priceComparison.className}">
                    <input type="number"
                        class="form-control form-control-sm form_price"
                        value="${price}"
                        min="0"
                        ${action === "removed" ? "disabled" : ""}
                    >
                    ${priceComparison.html}
                </td>

                <td>${gross.toFixed(2)}</td>

                <td class="${discountComparison.className}">
                    <input type="number"
                        class="form-control form-control-sm form_discount"
                        value="${discount}"
                        min="0"
                        max="100"
                        ${action === "removed" ? "disabled" : ""}
                    >
                    ${discountComparison.html}
                </td>

                <td class="${gstComparison.className}">
                    <select class="form-select form-select-sm form_gst"
                        ${action === "removed" ? "disabled" : ""}>
                        <option value="0" ${Number(gst) === 0 ? "selected" : ""}>0%</option>
                        <option value="5" ${Number(gst) === 5 ? "selected" : ""}>5%</option>
                        <option value="12" ${Number(gst) === 12 ? "selected" : ""}>12%</option>
                        <option value="18" ${Number(gst) === 18 ? "selected" : ""}>18%</option>
                        <option value="28" ${Number(gst) === 28 ? "selected" : ""}>28%</option>
                    </select>
                    ${gstComparison.html}
                </td>

                <td>${net.toFixed(2)}</td>

                <td>
                    <button type="button"
                        class="btn btn-danger btn-sm delete_btn" ${workflowStatus == "pending_employee_store_review" ? "disabled" : ""}>
                        <i class="fa fa-trash"></i>
                    </button>
                </td>

            </tr>

        `;

        tbody.append(row);

    });

    calc_totals();

}

function save_quotation_draft(quotation_data) {

    $("#save_draft_btn").prop("disabled", true);

    $.ajax({
        url: "php/save_quotation_draft.php",
        type: "post",
        data: quotation_data,
        dataType: "json",

        success: function (response) {

            if (response.status == "success") {

                Swal.fire({
                    title: "Draft Saved!",
                    text: "Quotation " + response.quotation_no + " saved successfully.",
                    icon: "success"
                });

                // Keep the saved quotation ID for future updates.
                $("#save_draft_btn").data("quotation_id", response.quotation_id);
                setTimeout(function () {
                    location.reload();
                }, 1000);

            } else {
                Swal.fire("Error", response.message, "error");
            }

        },

        error: function (xhr) {
            console.log(xhr.responseText);
            Swal.fire("Error", "Unable to save quotation draft.", "error");
        },

        complete: function () {
            $("#save_draft_btn").prop("disabled", false);
        }
    });

}

function update_quotation_draft(quotation_data) {

    $("#update_draft_btn, #cancel_quotation_btn").addClass("d-none");
    $("#save_draft_btn").removeClass("d-none");

    $.ajax({
        url: "php/update_quotation_draft.php",
        type: "post",
        data: quotation_data,
        dataType: "json",

        success: function (response) {

            if (response.status == "success") {

                Swal.fire({
                    title: "Updated!",
                    text: response.message,
                    icon: "success"
                });
                setTimeout(function () {
                    location.reload();
                }, 1000);

            } else {

                Swal.fire("Error", response.message, "error");

            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            Swal.fire("Error", "Unable to update quotation draft.", "error");
        },

        complete: function () {
            $("#update_draft_btn, #cancel_quotation_btn").removeClass("d-none");
            $("#save_draft_btn").addClass("d-none");
        }
    });

}


// function get_single_quotation(quotation_id) {

//     $.ajax({
//         url: "php/get_single_quotation.php",
//         type: "get",
//         data: {
//             quotation_id: quotation_id
//         },
//         dataType: "json",

//         success: function (response) {

//             console.log(response);

//             if (response.status == "success") {

//                 var quotation = response.quotation;
//                 var parts = response.parts;

//                 // Populate quotation details
//                 $("#quotation_number").val(quotation.quotation_no);
//                 $("#tally_qu_no").val(quotation.tally_quotation_no);

//                 $("#customer_name")
//                     .val(quotation.cus_name)
//                     .data("cus_id", quotation.cus_id)
//                     .data("cus_gst", quotation.cus_gst);

//                 $("#customer_contact").val(quotation.cus_phone);
//                 $("#customer_address").val(quotation.cus_addr);
//                 $("#quotation_date").val(quotation.dated);
//                 $("#qu_validity").val(quotation.valid_until);

//                 $("#ship_to_cus_name").val(quotation.ship_to_name);
//                 $("#ship_to_cus_contact").val(quotation.ship_to_phone);
//                 $("#ship_to_address").val(quotation.ship_to_addr);

//                 $("#quotation_remark").val(quotation.remark);

//                 $("#workflow_status").val(quotation.workflow_status || "draft");

//                 // Store quotation ID for updating later
//                 $("#update_draft_btn, #cancel_quotation_btn").data("quotation_id", quotation.quotation_id);
//                 $("#update_draft_btn, #cancel_quotation_btn").removeClass("d-none");
//                 $("#save_draft_btn").addClass("d-none");

//                 // Clear existing parts
//                 $("#parts_list_tbody").empty();

//                 var sub_total = 0;
//                 var gst_total = 0;
//                 var total = 0;
//                 var discount_total = 0;
//                 var products = [];

//                 // Populate all quotation parts
//                 parts.forEach(function (part, index) {
//                     products.push({
//                         quotation_part_price: part.quotation_part_price,
//                         quotation_part_qty: part.quotation_part_qty,
//                         quotation_part_discount: part.quotation_part_discount,
//                         quotation_part_gst: part.quotation_part_gst
//                     });

//                     var row = `
//                         <tr data-part-id="${part.quotation_part_part_id}"
//                             data-quotation-part-id="${part.quotation_part_id}">

//                             <td>${index + 1}</td>

//                             <td>
//                                 ${part.quotation_part_name}
//                                 <span class="text-muted">
//                                     (${part.quotation_part_no})
//                                 </span>
//                             </td>

//                             <td>
//                                 <input type="number"
//                                     class="form-control form-control-sm form_qty"
//                                     value="${part.quotation_part_qty}">
//                             </td>

//                             <td>
//                                 <select class="form-select form-select-sm form_uom">
//                                                     <option value="Nos" ${part.quotation_part_uom == "Nos" ? "selected" : ""}>Nos</option>
//                                                     <option value="No" ${part.quotation_part_uom == "No" ? "selected" : ""}>No</option>
//                                                     <option value="NUM" ${part.quotation_part_uom == "NUM" ? "selected" : ""}>NUM</option>
//                                                     <option value="Pcs" ${part.quotation_part_uom == "Pcs" ? "selected" : ""}>Pcs</option>
//                                                     <option value="Sets" ${part.quotation_part_uom == "Sets" ? "selected" : ""}>Sets</option>
//                                                     <option value="Sheet" ${part.quotation_part_uom == "Sheet" ? "selected" : ""}>Sheet</option>
//                                                     <option value="kgs" ${part.quotation_part_uom == "kgs" ? "selected" : ""}>kgs</option>
//                                                     <option value="Ltr" ${part.quotation_part_uom == "Ltr" ? "selected" : ""}>Ltr</option>
//                                                     <option value="mls" ${part.quotation_part_uom == "mls" ? "selected" : ""}>mls</option>
//                                                     <option value="Mts" ${part.quotation_part_uom == "Mts" ? "selected" : ""}>Mts</option>
//                                                     <option value="mtrs" ${part.quotation_part_uom == "mtrs" ? "selected" : ""}>mtrs</option>
//                                                     <option value="mm" ${part.quotation_part_uom == "mm" ? "selected" : ""}>mm</option>
//                                                     <option value="CUM" ${part.quotation_part_uom == "CUM" ? "selected" : ""}>CUM</option>
//                                                 </select>
//                             </td>

//                             <td><input type="text" class="form-control form-control-sm form_hsn" placeholder="HSN Code" value="${part.quotation_part_hsn}"></td>

//                             <td>
//                                 <input type="number"
//                                     class="form-control form-control-sm form_price"
//                                     value="${part.quotation_part_price}">
//                             </td>

//                             <td class="form_gross">${parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0)}</td>

//                             <td>
//                                 <input type="number"
//                                     class="form-control form-control-sm form_discount"
//                                     value="${part.quotation_part_discount}">
//                             </td>

//                             <td>
//                                 <select class="form-select form-select-sm form_gst">
//                                     <option value="0%" ${part.quotation_part_gst == "0%" ? "selected" : ""}>0%</option>
//                                     <option value="5" ${part.quotation_part_gst == "5" ? "selected" : ""}>5%</option>
//                                     <option value="18" ${part.quotation_part_gst == "18" ? "selected" : ""}>18%</option>
//                                     <option value="40" ${part.quotation_part_gst == "40" ? "selected" : ""}>40%</option>
//                                 </select>
//                             </td>

//                             <td class="form_net_total">${parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0) * (1 - parseFloat(part.quotation_part_discount || 0) / 100) * (1 + parseFloat(part.quotation_part_gst || 0) / 100)}</td>

//                             <td>
//                                 <button type="button"
//                                     class="btn btn-sm btn-danger delete_btn">
//                                     <i class="fas fa-trash-alt"></i>
//                                 </button>
//                             </td>

//                         </tr>
//                     `;

//                     $("#parts_list_tbody").append(row);

//                     sub_total += parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0);
//                     discount_total += parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0) * (parseFloat(part.quotation_part_discount || 0) / 100);
//                     gst_total += parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0) * (1 - parseFloat(part.quotation_part_discount || 0) / 100) * (parseFloat(part.quotation_part_gst || 0) / 100);
//                     total += parseFloat(part.quotation_part_price || 0) * parseFloat(part.quotation_part_qty || 0) * (1 - parseFloat(part.quotation_part_discount || 0) / 100) * (1 + parseFloat(part.quotation_part_gst || 0) / 100);

//                 });

//                 $("#subtotal_text").text(formatINR(sub_total));
//                 $("#discount_text").text(formatINR(discount_total));
//                 $("#gst_text").html(calculateGST1(products, quotation.state).html);
//                 $("#grand_total_text").text(formatINR(total));

//             } else {

//                 Swal.fire("Error", response.message, "error");

//             }
//         },

//         error: function (xhr) {
//             console.log(xhr.responseText);
//             Swal.fire("Error", "Unable to fetch quotation details.", "error");
//         }
//     });
// }
function get_single_quotation(quotation_id) {

    $.ajax({

        url: "php/get_single_quotation.php",
        type: "POST",
        data: {
            quotation_id: quotation_id
        },
        dataType: "json",

        success: function (response) {

            if (response.status !== "success") {
                salert("Error", response.message, "error");
                return;
            }

            var quotation = response.quotation;
            var parts = response.parts || [];
            var corrections = response.corrections || {};

            // =================================
            // CHECK CORRECTION WORKFLOW
            // =================================

            var isProductionCorrection =
                quotation.workflow_status ===
                'pending_employee_production_review';

            var isStoreCorrection =
                quotation.workflow_status ===
                'pending_employee_store_review';

            var isCorrection = isProductionCorrection || isStoreCorrection;

            // =================================
            // UPDATE SUBMIT BUTTON
            // =================================

            if (isProductionCorrection) {

                $("#save_draft_btn").addClass("d-none");
                $("#submit_quotation_btn").html(
                    '<i class="fa fa-paper-plane"></i> Resubmit to Production Head'
                );

            } else if (isStoreCorrection) {

                $("#save_draft_btn").addClass("d-none");
                $("#submit_quotation_btn").html(
                    '<i class="fa fa-paper-plane"></i> Resubmit to Store'
                );
                $("#add_parts_btn, #parts").addClass("d-none");


            } else {

                $("#save_draft_btn").addClass("d-none");
                $("#update_draft_btn").removeClass("d-none").data("quotation_id", quotation_id);
                $("#submit_quotation_btn").html(
                    '<i class="fa fa-paper-plane"></i> Submit For Approval'
                );

            }



            // Show quotation correction information
            if (isCorrection) {

                showQuotationCorrectionInfo(
                    quotation,
                    corrections
                );

            } else {

                $("#correction_info").addClass("d-none");

            }

            // Populate existing quotation details
            $("#quotation_number").val(quotation.quotation_no);
            $("#tally_qu_no").val(quotation.tally_quotation_no);
            $("#quotation_date").val(quotation.dated);
            $("#qu_validity").val(quotation.valid_until);

            $("#customer_name")
                .val(quotation.cus_name)
                .data("cus_id", quotation.cus_id);

            $("#customer_contact").val(quotation.cus_phone);
            $("#customer_address").val(quotation.cus_addr);
            $("#customer_gst").val(quotation.cus_gst);
            $("#customer_pincode").val(quotation.cus_pincode);

            $("#ship_to_cus_name").val(quotation.ship_to_name).data("cus_id", quotation.ship_to_cus_id);
            $("#ship_to_cus_contact").val(quotation.ship_to_phone);
            $("#ship_to_address").val(quotation.ship_to_addr);
            $("#ship_to_cus_gst").val(quotation.ship_to_gst);
            $("#ship_to_cus_pincode").val(quotation.ship_to_pincode);

            $("#quotation_remark").val(quotation.remark);
            $("#state").val(quotation.state);
            $("#country").val(quotation.country).trigger("change");
            setTimeout(function () {
                $("#ship_to_state").val(quotation.ship_to_state);
            }, 1000);

            // Render products with correction details
            renderQuotationProducts(
                parts,
                corrections,
                isCorrection,
                quotation.workflow_status
            );

            // Set quotation ID
            $("#quotation_id").val(quotation.quotation_id);

            // Show the existing quotation editing page
            $("#quotation_list_section").addClass("d-none");
            $("#quotation_entry_section").removeClass("d-none");

        },

        error: function (xhr) {

            console.log(xhr.responseText);

            salert("Error", "Unable to fetch quotation details.", "error");

        }

    });

}

// function get_employee_quotation(emp_id) {

//     $.ajax({
//         url: "php/get_employee_quotation.php",
//         type: "get",
//         data: { emp_id: emp_id },
//         dataType: "json",
//         success: function (response) {


//             if (response.length > 0) {
//                 // Handle the retrieved quotations here
//                 console.log(response);

//                 var quotations = response;

//                 var quotationsTable = $("#quotations_tbody");
//                 quotationsTable.empty();
//                 var count = 1;
//                 quotations.forEach(function (quotation) {
//                     var current_approval_level = '';
//                     if (quotation.current_approval_level == 'employee') {
//                         current_approval_level = 'Employee';
//                     } else if (quotation.current_approval_level == 'production_head') {
//                         current_approval_level = 'Waiting for Production Head Approval';
//                     } else if (quotation.current_approval_level == 'store') {
//                         current_approval_level = 'Waiting for Store Approval';
//                     }

//                     var workflow_status = '';
//                     if (quotation.workflow_status == 'draft') {
//                         workflow_status = 'Pending';
//                     } else if (quotation.workflow_status == 'pending_production') {
//                         workflow_status = 'Production Head Approval Pending';
//                     }
//                     else if (quotation.workflow_status == 'pending_employee_production_review') {
//                         workflow_status = 'Pending Employee Correction From Production Head';
//                     } else if (quotation.workflow_status == 'pending_store') {
//                         workflow_status = 'Store Approval Pending';
//                     }

//                     var row = `<tr>
//                         <td>${count}</td>
//                         <td>${quotation.quotation_no}</td>
//                         <td>${quotation.employee_name} - <strong class="text-primary">${quotation.cus_phone}</strong></td>
//                         <td>${quotation.state}</td>
//                         <td>${quotation.created_at}</td>
//                         <td>${quotation.status}</td>
//                         <td><strong>${current_approval_level}</strong> - <span class='badge bg-secondary'>${workflow_status}</span></td>
//                         <td>
//                             <button class="btn btn-primary btn-sm view-quotation" data-quotation-id="${quotation.quotation_id}"><i class="fa fa-eye"></i></button>
//                             <button class="btn btn-secondary btn-sm edit-quotation ${(quotation.section_status == 'rejected' || quotation.section_status == 'pending') && quotation.current_approval_level == 'employee' && quotation.status == 'created' ? '' : 'd-none'}" data-quotation-id="${quotation.quotation_id}"><i class="fa fa-edit"></i></button>
//                             <button class="btn btn-danger btn-sm cancel-quotation ${(quotation.section_status == 'rejected' || quotation.section_status == 'pending') && quotation.current_approval_level == 'employee' && quotation.status == 'created' ? '' : 'd-none'}" data-quotation-id="${quotation.quotation_id}"><i class="fa fa-times"></i></button>
//                         </td>
//                         </tr>`;
//                     quotationsTable.append(row);
//                     count++;
//                 });
//             } else {
//                 console.log("No quotations found for this employee.");
//             }

//         },
//         error: function (xhr) {
//             console.log(xhr.responseText);
//         }
//     });

// }

function get_employee_quotation(emp_id) {

    $.ajax({

        url: "php/get_employee_quotation.php",
        type: "GET",
        data: {
            emp_id: emp_id,
            approval_level: $("#approval_level").val()
        },
        dataType: "json",

        success: function (response) {

            var quotationsTable = $("#quotations_tbody");

            quotationsTable.empty();

            if (
                !response ||
                response.status !== "success" ||
                !Array.isArray(response.data) ||
                response.data.length === 0
            ) {
                console.log("No quotations found for this employee.");
                quotationsTable.html(`
                    <tr>
                        <td colspan="9" class="text-center text-muted">
                            No quotations found.
                        </td>
                    </tr>
                `);
                return;
            }

            console.log(response.data);

            var count = 1;

            response.data.forEach(function (quotation) {

                // =====================================
                // CURRENT APPROVAL LEVEL
                // =====================================

                var current_approval_level = '';

                switch (quotation.current_approval_level) {

                    case 'marketing':
                        current_approval_level = `<strong>Marketing</strong>`;
                        break;

                    case 'production':
                        current_approval_level = `<strong>Production</strong>`;
                        break;

                    case 'accounts':
                        current_approval_level = `<strong>Accounts</strong>`;
                        break;

                    case 'store':
                        current_approval_level = `<strong>Store</strong>`;
                        break;

                    case 'dcf':
                        current_approval_level = `<strong>DCF</strong>`;
                        break;

                    case 'dispatch':
                        current_approval_level = `<strong>Dispatch</strong>`;
                        break;

                    case 'delivered':
                        current_approval_level = `<strong>Delivered</strong>`;
                        break;

                    default:
                        current_approval_level = quotation.current_approval_level;

                }

                // =====================================
                // WORKFLOW STATUS
                // =====================================

                var workflow_status = '';



                switch (quotation.workflow_status) {

                    case 'draft':
                        workflow_status = `<span class="workflow-badge badge-draft">Draft</span>`;
                        break;

                    case 'pending_production':
                        workflow_status = `<span class="workflow-badge badge-production">Production Head Approval Pending</span>`;
                        break;

                    case 'pending_employee_production_review':
                        workflow_status = `<span class="workflow-badge badge-production-correction">Production Head Corrections Required</span>`;
                        break;

                    case 'accounts_pending':
                        workflow_status = `<span class="workflow-badge badge-accounts-pending">Accounts Approval Pending</span>`;
                        break;

                    case 'accounts_confirmed':
                        workflow_status = `<span class="workflow-badge badge-accounts-approved">Accounts Approved</span>`;
                        break;

                    case 'pending_store':
                        workflow_status = `<span class="workflow-badge badge-store-pending">Store Approval Pending</span>`;
                        break;

                    case 'store_confirmed':
                        workflow_status = `<span class="workflow-badge badge-store-confirmed">Store Confirmed. Need to create DCF if payment approved</span>`;
                        break;

                    case 'pending_production_head_review':
                        workflow_status = `<span class="workflow-badge badge-split-review">Store Split Request – Production Head Approval</span>`;
                        break;

                    case 'pending_employee_store_review':
                        workflow_status = `<span class="workflow-badge badge-store-correction">Store Correction Required</span>`;
                        break;

                    case 'dcf_payment_approval_pending':
                        workflow_status = `<span class="workflow-badge badge-dcf-payment">DCF Payment Approval Pending</span>`;
                        break;

                    case 'ready_to_parcel':
                        workflow_status = `<span class="workflow-badge badge-parcel">Ready to Parcel</span>`;
                        break;

                    case 'ready_to_dispatch':
                        workflow_status = `<span class="workflow-badge badge-dispatch">Ready to Dispatch</span>`;
                        break;

                    case 'delivered':
                        workflow_status = `<span class="workflow-badge badge-delivered">Delivered</span>`;
                        break;

                    default:
                        workflow_status = quotation.workflow_status;
                }






                // =====================================
                // EMPLOYEE EDIT PERMISSION
                // =====================================

                var employeeCanEdit = (quotation.section_status == 'pending' && quotation.status === 'created') || (quotation.section_status == 'store' && quotation.status === 'created' && quotation.workflow_status === 'pending_employee_store_review');

                // =====================================
                // EMPLOYEE CANCEL PERMISSION
                // =====================================

                var employeeCanCancel = (quotation.section_status == 'pending' && quotation.status === 'created');

                // =====================================
                // EMPLOYEE MOVE TO STORE PERMISSION
                // =====================================

                var moveToStore = (quotation.workflow_status == 'accounts_confirmed' && quotation.status === 'created' && quotation.section_status == 'pending');

                // =====================================
                // EMPLOYEE DCF PERMISSION
                // =====================================

                var dcf_btn = (quotation.workflow_status === 'store_confirmed' && quotation.payment_status == 'approved' && quotation.section_status == 'store' && quotation.status === 'created');

                // =====================================
                // EMPLOYEE PAYMENT PERMISSION
                // =====================================

                // var employeeCanAddPayment = ( quotation.status === 'created' && quotation.section_status !== 'dcf');

                // =====================================
                // TABLE ROW
                // =====================================


                var row = `

                    <tr>

                        <td>${count}</td>

                        <td>
                            ${quotation.quotation_no}
                            ${quotation.parent_quotation_no ? `<br><small class="badge bg-info text-dark">Parent: ${quotation.parent_quotation_no}</small>` : ''}
                        </td>

                        <td>
                            ${quotation.cus_name}
                            -
                            <strong class="text-primary">
                                ${quotation.cus_phone || ''}
                            </strong>
                        </td>

                        <td>
                            ${quotation.state}
                        </td>

                        <td>
                            ${quotation.created_at}
                        </td>

                        <td>
                            ${quotation.status == 'completed' ? 'delivered' : quotation.status}
                        </td>

                        <td>

                                ${current_approval_level}

                            <br>

                                ${workflow_status}


                        </td>

                       <td>
                            <div class="quotation-payment-summary">

                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small text-muted">Received</span>
                                    <strong class="small text-success">
                                        ₹${formatINRw(Number(quotation.total_received) || 0)}
                                    </strong>
                                </div>

                                <div class="progress mb-2" style="height: 6px;">
                                    <div class="progress-bar bg-success"
                                        role="progressbar"
                                        style="width: ${Math.min(
                    100,
                    quotation.total_amount > 0
                        ? (Number(quotation.total_received) / Number(quotation.total_amount)) * 100
                        : 0
                )
                    }%">    
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted">Total</span>
                                    <span class="fw-semibold">
                                        ₹${formatINRw(Number(quotation.total_amount) || 0)}
                                    </span>
                                </div>

                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-success">
                                        <i class="fa fa-check-circle me-1"></i>Paid
                                    </span>
                                    <span>
                                        ₹${formatINRw(Number(quotation.total_paid) || 0)}
                                    </span>
                                </div>

                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-primary">
                                        <i class="fa fa-wallet me-1"></i>Advance
                                    </span>
                                    <span>
                                        ₹${formatINRw(Number(quotation.advance_used) || 0)}
                                    </span>
                                </div>

                                <div class="d-flex justify-content-between small pt-1 border-top">
                                    <strong class="text-danger">Balance</strong>
                                    <strong class="text-danger">
                                        ₹${formatINRw(Number(quotation.balance) || 0)}
                                    </strong>
                                </div>

                            </div>
                        </td>

                        <td>

                            <button
                                class="btn btn-primary btn-sm view-quotation"
                                data-quotation-id="${quotation.quotation_id}"
                                title="View Quotation">

                                <i class="fa fa-eye"></i>

                            </button>

                            <button
                                class="btn btn-warning text-dark btn-sm edit-quotation ${employeeCanEdit ? '' : 'd-none'}"
                                data-quotation-id="${quotation.quotation_id}" data-workflow-status="${quotation.workflow_status}"
                                title="${employeeCanEdit ? 'Edit / Review Corrections' : 'Edit Quotation'}">

                                <i class="fa fa-edit"></i>

                            </button>

                            <button
                                class="btn btn-danger btn-sm cancel-quotation ${employeeCanCancel ? '' : 'd-none'}"
                                data-quotation-id="${quotation.quotation_id}"
                                title="Cancel Quotation">

                                <i class="fa fa-times"></i>

                            </button>

                            <button
                                class="btn btn-secondary btn-sm move-to-store ${moveToStore ? '' : 'd-none'}"
                                data-quotation-id="${quotation.quotation_id}"
                                title="Move to Store">

                                <i class="fa fa-arrow-right"></i>

                            </button>

                            <button
                                class="btn btn-outline-success btn-sm add-payment"
                                data-quotation-id="${quotation.quotation_id}" data-cus-id="${quotation.cus_id}" data-total-amount="${quotation.total_amount}"
                                title="Add Payment">

                                <i class="fa-solid fa-indian-rupee-sign"></i>

                            </button>

                            <button type="button" data-cus_id="${quotation.cus_id}" value="${quotation.quotation_id}" class="${dcf_btn ? '' : 'd-none'} btn btn-outline-primary btn-sm border-0  dcf_btn"><i class="fa-regular fa-file"></i></button>

                        </td>

                    </tr>

                `;

                quotationsTable.append(row);

                count++;

            });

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
        data: {
            quotation_id: quotation_id,
            emp_id: current_user_id
        },
        dataType: "json",
        success: function (response) {

            if (response.status == "success") {
                Swal.fire("Success", "Quotation has been cancelled.", "success").then(() => {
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
                )
                setTimeout(function () {
                    location.reload();
                }, 1000);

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

function update_quotation_status_sales(quotation_id) {
    $.ajax({

        url: "php/update_quotation_status_sales.php",

        type: "POST",

        data: {
            quotation_id: quotation_id,
            emp_id: current_user_id,
        },

        dataType: "json",

        success: function (response) {

            if (response.status === "success") {

                get_single_quotation(quotation_id);

            } else {


                salert(
                    "Error",
                    response.message,
                    "error"
                );

            }

        },

        error: function (xhr) {

            console.log(xhr.responseText);


            salert(
                "Error",
                "Unable to update quotation status.",
                "error"
            );

        }

    });
}

function update_quotation_status_to_store(quotation_id) {
    $.ajax({

        url: "php/update_quotation_status_to_store.php",

        type: "POST",

        data: {
            quotation_id: quotation_id,
            emp_id: current_user_id,
        },

        dataType: "json",

        success: function (response) {

            if (response.status === "success") {

                salert(
                    "Success",
                    "Quotation moved to store successfully.",
                    "success"
                );
                setTimeout(function () {
                    window.location.reload();
                }, 1000);

            } else {


                salert(
                    "Error",
                    response.message,
                    "error"
                );

            }

        },

        error: function (xhr) {

            console.log(xhr.responseText);


            salert(
                "Error",
                "Unable to update quotation status.",
                "error"
            );

        }

    });
}

function get_banks(empId) {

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

            $("#godown_bank").empty();

            let count = 0;

            if (response.data.length === 0) {

                $("#godown_bank").html(`
                    <option value="">No bank details found</option>
                `);

                return;
            }

            $("#godown_bank").html(`
                    <option value="">Select Bank</option>
                `);

            response.data.forEach(function (obj) {

                count++;


                $("#godown_bank").append(`
                    <option value="${obj.id}">${obj.bank_reference_name} - ${obj.account_number}</option>
                `);

            });

        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch bank details.", "error");
        }
    });
}

function get_quotation_no() {

    $.ajax({
        url: "php/get_quotation_no.php",
        type: "get",
        dataType: "json",
        success: function (response) {

            if (response.status == "success") {

                $("#quotation_number").val(response.quotation_no);

            } else {

                salert("Error", "Unable to generate quotation number", "error");

            }

        },
        error: function (xhr) {
            console.log(xhr.responseText);
        }
    });

}

function insert_quotation_payment(quotation_id, amount, payment_date, ref_no, utr_no, bank_id) {

    $.ajax({
        url: "php/insert_quotation_payment.php",
        type: "POST",
        dataType: "json",
        data: {
            qid: quotation_id,
            amount: amount,
            payment_date: payment_date,
            ref_no: ref_no,
            utr_no: utr_no,
            emp_id: current_user_id,
            bank_id: bank_id
        },
        success: function (response) {
            if (response.status === "success") {
                salert("Success", response.message, "success");
                get_customer_advance($("#payment_add_btn").data("cus-id"));
                get_banks();
                get_quotation_payment(quotation_id);
            } else {
                salert("Error", response.message, "error");
            }
        },
        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to insert payment.", "error");
        }
    });




}

function get_customer_advance(cus_id) {




    $.ajax({
        url: "php/get_sales_advance.php",
        type: "get", //send it through get method
        data: {
            cus_id: cus_id

        },
        success: function (response) {

            console.log(response);

            if (response.trim() != "error") {
                $(" #advance_payment_tbody").empty();
                if (response.trim() != "0 result") {
                    $(" #advance_payment_card").removeClass("d-none");
                    var obj = JSON.parse(response);
                    var count = 0

                    obj.forEach(function (obj) {
                        count += 1;


                        $("#advance_payment_tbody").append(`<tr data-bank_id='${obj.bank_id}' data-advance_id='${obj.advance_id}' data-payment_id='${obj.payment_id}' data-ref_no='${obj.ref_no}' data-payment_date='${obj.payment_date}' style='font-size: 10px'><td>${count}</td><td>${obj.utr_no}</td><td>${obj.balance_amount}</td></tr>`)
                    });

                }
                else {
                    // $("#@id@") .append("<td colspan='0' scope='col'>No Data</td>");

                }
            }





        },
        error: function (xhr) {
            //Do Something to handle error
        }
    });




}


function get_quotation_payment(qid) {

    $.ajax({
        url: "php/get_quotation_payment.php",
        type: "GET",
        data: {
            qid: qid
        },
        dataType: "json",

        success: function (response) {

            console.log(response);

            if (response.status === "success") {

                var payment = response.payment;
                var obj = response.payment_details;

                var count = 0;

                $("#payment_table").empty();

                $("#payment_add_btn").data("qid", qid);

                // ========  DIRECT PAYMENT DETAILS ======

                var received_details = obj.received_details
                    ? (typeof obj.received_details === "string"
                        ? JSON.parse(obj.received_details)
                        : obj.received_details)
                    : [];

                received_details.forEach(function (item) {

                    count++;

                    var sts = "";

                    if (item.sts === "approved") {
                        sts = "<i class='fa-solid fa-thumbs-up text-success'></i>";
                    }
                    else if (item.sts === "decline") {
                        sts = "<i class='fa-solid fa-thumbs-down text-danger'></i>";
                    }
                    else {
                        sts = "<i class='fa-solid fa-hourglass-half text-warning'></i>";
                    }

                    $('#payment_table').append(`
                        <tr class="small">
                            <td>${count}</td>
                            <td contenteditable="true">${item.ref_no || ''}</td>
                            <td contenteditable="true">${item.utr_no || ''}</td>
                            <td>${formatINRw(Number(item.amount) || 0)}</td>
                            <td>${item.payment_date || ''}</td>
                            <td>${sts}</td>
                            <td>
                                <button
                                    value="${qid}"
                                    data-payment_id="${item.payment_id}"
                                    class="btn btn-outline-danger btn-sm border-0 delete_payment"
                                    type="button">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `);

                });

                // =======  ADVANCE USED DETAILS ===================

                var advance_taken_details = obj.advance_taken_details
                    ? (typeof obj.advance_taken_details === "string"
                        ? JSON.parse(obj.advance_taken_details)
                        : obj.advance_taken_details)
                    : [];

                advance_taken_details.forEach(function (advance) {

                    count++;

                    $('#payment_table').append(`
                        <tr class="small">
                            <td>${count}</td>
                            <td>${advance.ref_no || ''}</td>
                            <td>${advance.utr_no || ''}</td>
                            <td>${formatINRw(Number(advance.advance_taken) || 0)}</td>
                            <td>${advance.payment_date || ''}</td>
                            <td>
                                <span class="badge bg-info">Advance Used</span>
                            </td>
                            <td>
                                <button
                                    value="${qid}"
                                    data-advance_id="${advance.advance_id}"
                                    class="btn btn-outline-danger btn-sm border-0 delete_advance"
                                    type="button">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `);

                });

                // ===== QUOTATION PAYMENT SUMMARY =====

                $("#total_quotation_amount").text(
                    formatINRw(Number(payment.total_amount) || 0)
                );

                $("#total_paid_amount").text(
                    formatINRw(Number(payment.total_received) || 0)
                );

                $("#quotation_balance").text(
                    formatINRw(Number(payment.balance < 0 ? 0 : payment.balance) || 0)
                );

                // Optional: display advance used separately
                $("#total_advance_used").text(
                    formatINRw(Number(payment.total_advance_used) || 0)
                );

                if (count === 0) {
                    $("#payment_table").append(`
                        <tr>
                            <td colspan="7" class="text-center small">
                                No payment records found.
                            </td>
                        </tr>
                    `);
                }

            } else {

                console.log(
                    response.message || "Unable to fetch payment details."
                );

            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
        }
    });

}


function insert_quotation_payment_advance(payment_id, advance_id, amount, qid, cus_id) {

    console.log(payment_id, advance_id, amount, qid, cus_id);

    $.ajax({
        url: "php/insert_quotation_payment_advance.php",
        type: "post", //send it through get method
        data: {
            payment_id: payment_id,
            amount: amount,
            qid: qid,
            cus_id: cus_id,
            advance_ref_id: advance_id,
            emp_id: current_user_id

        },
        success: function (response) {

            console.log(response);

            if (response.status === "success") {

                $("#payment_cancel_btn").addClass("d-none");
                $("#payment_add_btn").removeClass("d-none");
                salert("Success", response.message || "Payment Added", "success")
                $('#ref_no').val("")
                $('#utr_no').val("")
                $('#amount').val('').prop("disabled", false);
                $('#amount').data({ "advance_id": "", "payment_id": "" })
                $('#payment_date').val("")
                $("#extra_payment").val(0);


                get_customer_advance($("#payment_add_btn").data("cus-id"));
                get_banks();
                get_quotation_payment(qid)

            }
            else {
                salert("Error", response.message || "Failed to add payment", "error");
            }





        },
        error: function (xhr) {
            salert("Warning", xhr.responseText, "warning");
        }
    });




}

function na_delete_sales_pay(payment_id, qid, cus_id) {

    console.log(payment_id, qid, cus_id);



    $.ajax({
        url: "php/delete_sales_pay.php",
        type: "get", //send it through get method
        data: {
            payment_id: payment_id,


        },
        success: function (response) {

            console.log(response)


            if (response.includes("ok")) {

                shw_toast("Success", "Payment Deleted ", "success")
                get_customer_advance(cus_id);
                get_banks();
                get_quotation_payment(qid);

            }





        },
        error: function (xhr) {
            //console.logxhr.responseText);
            salert("Warning", xhr.responseText, "warning");
        }
    });




}

function delete_sales_pay(advance_id, qid, cus_id) {

    console.log(advance_id, qid, cus_id);



    $.ajax({
        url: "php/delete_sale_payment_advance.php",
        type: "post", //send it through get method
        data: {
            advance_id: advance_id,


        },
        success: function (response) {

            console.log(response)

            if (response.toString().includes("ok")) {

                shw_toast("Success", "Payment Deleted ", "success")
                get_customer_advance(cus_id);
                get_banks();
                get_quotation_payment(qid);


            }





        },
        error: function (xhr) {
            salert("Warning", xhr.responseText, "warning");
        }
    });




}

function get_all_internal_godown1() {


    $.ajax({
        url: "php/select_all_internal_godown.php",
        type: "get", //send it through get method
        data: {

        },
        success: function (response) {
            console.log(response);


            if (response.trim() != "error") {
                $('#from_godown').empty();
                $('#from_godown').append('<option value="">Select Godown</option>');
                if (response.trim() != "0 result") {

                    var obj = JSON.parse(response);
                    var count = 0


                    obj.forEach(function (obj) {
                        count = count + 1;

                        $('#from_godown').append(`<option value = '${obj.internal_godown_id}'>${obj.godown_name}</option>`)

                    });


                }
                else {
                    // $("#@id@") .append("<td colspan='0' scope='col'>No Data</td>");

                }
            }





        },
        error: function (xhr) {
            //Do Something to handle error
        }
    });




}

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