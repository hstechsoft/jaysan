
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
    get_parcel_types();

    $("#emp_id").val(current_user_id);

    $("#unamed").text(localStorage.getItem("ls_uname"))

    $("#searchParcelInput").on("keyup", function () {
        var value = $(this).val().toLowerCase();

        $("#parcel_details_tbody tr").filter(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    // States and Areas Management

    $("#addareaModal").on("show.bs.modal", function () {

        resetCountryForm();
        resetStateForm();
        resetAreaForm();

        get_countries();
        get_states("");
        get_areas("");
    });


    $("#cancelState").on("click", resetStateForm);
    $("#cancelArea").on("click", resetAreaForm);

    $('#state_auto').on('input', function () {
        //check the value not empty
        if ($('#state_auto').val() != "") {
            $('#state_auto').data("state_id", '');

            $('#state_auto').autocomplete({
                //get data from databse return as array of object which contain label,value

                source: function (request, response) {
                    $.ajax({
                        url: "php/get_states_auto.php",
                        type: "get", //send it through get method
                        data: {

                            state: request.term


                        },
                        dataType: "json",
                        success: function (data) {

                            console.log(data);
                            response($.map(data, function (item) {
                                return {
                                    label: item.state,
                                    value: item.state,
                                    state_id: item.state_id,
                                    // part_name: item.part_name
                                };
                            }));

                        }

                    });
                },
                minLength: 2,
                cacheLength: 0,
                select: function (event, ui) {

                    $(this).data("state_id", ui.item.state_id);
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

    $('#village').on('input', function () {
        //check the value not empty
        if ($('#village').val() != "") {
            $('#village').data("village_id", '');

            $('#village').autocomplete({
                //get data from databse return as array of object which contain label,value

                source: function (request, response) {
                    $.ajax({
                        url: "php/get_village_auto.php",
                        type: "get", //send it through get method
                        data: {

                            village: request.term


                        },
                        dataType: "json",
                        success: function (data) {

                            console.log(data);
                            response($.map(data, function (item) {
                                return {
                                    label: item.village,
                                    value: item.village,
                                    village_id: item.id,
                                    // part_name: item.part_name
                                };
                            }));

                        }

                    });
                },
                minLength: 2,
                cacheLength: 0,
                select: function (event, ui) {

                    $(this).data("village_id", ui.item.village_id);
                    //   $('#part_name_out').data("selected-part_id", ui.item.id);
                    //   $('#part_name_out').val(ui.item.part_name)
                    //  get_bom(ui.item.id)
                    console.log($("#village").data("village_id"));



                },

            }).autocomplete("instance")._renderItem = function (ul, item) {
                return $("<li>")
                    .append("<div style='font-size:12px;'><strong>" + item.label + "</strong></div>")
                    .appendTo(ul);
            };
        }

    });

    $("#addCountry").on("click", function () {

        let countryName = $("#country_name").val().trim();
        let countryStatus = $("#country_status").val();
        let countryId = $("#country_id").val();

        if (!countryName) {
            salert("Warning", "Country name cannot be empty.", "warning");
            return;
        }

        let formdata = new FormData();

        formdata.set("country", countryName);
        formdata.set("status", countryStatus);
        formdata.set("country_id", countryId);

        if (countryId) {
            update_country(formdata);
        } else {
            insert_country(formdata);
        }
    });

    $("#country_list_tbody").on("click", ".edit_btn", function () {

        let row = $(this).closest("tr");

        $("#country_id").val(row.data("country_id"));
        $("#country_name").val(row.data("country")).prop("disabled", false);
        $("#country_status").val(row.data("status"));

        $("#addCountry").html(
            '<i class="fa fa-save"></i> Update'
        );
    });

    $("#country_list_tbody").on("click", ".delete_btn", function () {

        let countryId = $(this).closest("tr").data("country_id");

        if (!countryId || countryId <= 0) {
            salert("Warning", "Invalid country ID.", "warning");
            return;
        }

        Swal.fire({
            title: "Are you sure?",
            text: "This will delete the country and its associated states and villages!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, delete it!"
        }).then((result) => {

            if (result.isConfirmed) {

                $.ajax({
                    url: "php/delete_country.php",
                    type: "POST",
                    data: {
                        country_id: countryId
                    },
                    dataType: "json",

                    success: function (response) {

                        if (response.status === "success") {

                            salert("Success", response.message, "success");

                            resetCountryForm();
                            resetStateForm();
                            resetAreaForm();

                            get_countries();
                            get_states("");
                            get_areas("");

                        } else {
                            salert("Error", response.message, "error");
                        }
                    },

                    error: function (xhr) {
                        console.log(xhr.responseText);
                        salert("Error", "Unable to delete country.", "error");
                    }
                });
            }
        });
    });

    $("#cancelCountry").on("click", function () {
        resetCountryForm();
    });


    $("#country_select").on("change", function () {

        let countryId = $(this).val();

        $("#state_select").html(
            '<option value="">Select state</option>'
        );

        $("#area_list_tbody").empty();

        get_states(countryId);
    });

    $("#state_list_tbody").on("click", ".edit_btn", function () {

        let row = $(this).closest("tr");

        $("#state_id").val(row.data("state_id"));
        $("#state_name").val(row.data("state")).prop("disabled", false);
        $("#state_status").val(row.data("status"));
        $("#country_select").val(row.data("country_id"));

        $("#addState").html('<i class="fa fa-save"></i> Update');
    });

    $("#state_select").on("change", function () {

        let stateId = $(this).val();

        // resetAreaForm();

        get_areas(stateId);
    });

    $("#addState").on("click", function () {

        let stateName = $("#state_name").val().trim();
        let stateStatus = $("#state_status").val();
        let stateId = $("#state_id").val();
        let countryId = $("#country_select").val();

        if (!countryId) {
            salert("Warning", "Please select a country.", "warning");
            return;
        }
        if (!stateName) {
            salert("Warning", "State name cannot be empty.", "warning");
            return;
        }

        let formdata = new FormData();

        formdata.set("country_id", countryId);
        formdata.set("state", stateName);
        formdata.set("status", stateStatus);
        formdata.set("state_id", stateId);

        if (stateId) {
            update_state(formdata);
        } else {
            insert_state(formdata);
        }
    });

    $("#area_list_tbody").on("click", ".edit_btn", function () {

        let row = $(this).closest("tr");

        $("#state_select").val(row.data("state_id"));
        $("#area_id").val(row.data("area_id"));
        $("#area_name").val(row.data("village")).prop("disabled", false);
        $("#area_status").val(row.data("status"));

        $("#addArea").html('<i class="fa fa-save"></i> Update');

    });

    $("#addArea").on("click", function () {

        let stateId = $("#state_select").val();
        let areaName = $("#area_name").val().trim();
        let areaStatus = $("#area_status").val();
        let areaId = $("#area_id").val();

        if (!stateId) {
            salert("Warning", "Please select a state.", "warning");
            return;
        }

        if (!areaName) {
            salert("Warning", "Area name cannot be empty.", "warning");
            return;
        }

        let formdata = new FormData();

        formdata.set("state_id", stateId);
        formdata.set("village", areaName);
        formdata.set("status", areaStatus);
        formdata.set("village_id", areaId);

        if (areaId) {
            update_village(formdata);
        } else {
            insert_village(formdata);
        }
    });

    $("#state_list_tbody").on("click", ".delete_btn", function () {

        let stateId = $(this).closest("tr").data("state_id");

        if (!stateId || stateId <= 0) {
            salert("Warning", "Invalid state ID.", "warning");
            return;
        }

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, delete it!"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "php/delete_state.php",
                    type: "POST",
                    data: { state_id: stateId },
                    dataType: "json",

                    success: function (response) {

                        if (response.status === "success") {

                            salert("Success", "State deleted successfully.", "success");

                            resetStateForm();
                            get_states();

                        } else {
                            salert("Error", response.message, "error");
                        }
                    },

                    error: function (xhr) {
                        console.log(xhr.responseText);
                        salert("Error", "Unable to delete state.", "error");
                    }
                });
            }
        });

    });

    $("#area_list_tbody").on("click", ".delete_btn", function () {

        let villageId = $(this).closest("tr").data("area_id");

        if (!villageId || villageId <= 0) {
            salert("Warning", "Invalid area ID.", "warning");
            return;
        }
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, delete it!"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "php/delete_village.php",
                    type: "POST",
                    data: { village_id: villageId },
                    dataType: "json",

                    success: function (response) {

                        if (response.status === "success") {

                            salert("Success", "Area deleted successfully.", "success");

                            resetAreaForm();
                            get_areas($("#state_select").val());

                        } else {
                            salert("Error", response.message, "error");
                        }
                    },

                    error: function (xhr) {
                        console.log(xhr.responseText);
                        salert("Error", "Unable to delete area.", "error");
                    }
                });
            }
        });
        return;

    });

    // parcels management functions

    // parcel types management functions

    $("#saveParcelType").on("click", function () {

        let parcelType = $("#parcel_type").val().trim();
        let status = $("#parcel_type_status").val();
        let parcel_type_id = $("#parcel_type_id").val();

        if (!parcelType) {
            salert("Warning", "Parcel type cannot be empty.", "warning");
            return;
        }

        if (!status) {
            salert("Warning", "Parcel status cannot be empty.", "warning");
            return;
        }

        if (!current_user_id) {
            salert("Error", "Employee ID is missing.", "error");
            return;
        }

        let formdata = new FormData();

        formdata.set("parcel_type", parcelType);
        formdata.set("status", status);
        formdata.set("emp_id", current_user_id);

        if (parcel_type_id) {

            formdata.set("parcel_type_id", parcel_type_id);
            update_parcel_type(formdata);

        } else {

            insert_parcel_type(formdata);
        }
    });

    $("#parcel_types_tbody").on("click", ".edit_btn", function () {

        let row = $(this).closest("tr");

        let parcel_type_id = row.data("parcel_type_id");
        let parcel_type = row.data("parcel_type");
        let status = row.data("status");

        $("#parcel_type_id").val(parcel_type_id);
        $("#parcel_type").val(parcel_type).prop("disabled", false);
        $("#parcel_type_status").val(status);

        $("#saveParcelType")
            .html('<i class="fa fa-save me-1"></i> Update Parcel Type')
            .prop("disabled", false);

        $("#cancelParcelType").removeClass("d-none");
    });

    $("#cancelParcelType").on("click", function () {
        resetParcelTypeForm();
    });

    $("#parcel_types_tbody").on("click", ".delete_btn", function () {

        let row = $(this).closest("tr");

        let parcel_type_id = row.data("parcel_type_id");

        if (!parcel_type_id) {
            salert("Warning", "Parcel type ID is missing.", "warning");
            return;
        }

        Swal.fire({
            title: "Are you sure?",
            text: "All parcel names and services under this type will also be deleted.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, delete it!"
        }).then((result) => {

            if (result.isConfirmed) {

                $.ajax({
                    url: "php/delete_parcel_type.php",
                    type: "POST",
                    data: {
                        parcel_type_id: parcel_type_id
                    },
                    dataType: "json",

                    success: function (response) {

                        if (response.status === "success") {

                            salert("Success", response.message, "success");

                            if ($("#parcel_type_id").val() == parcel_type_id) {
                                resetParcelTypeForm();
                            }

                            if ($("#name_parcel_type_id").val() == parcel_type_id) {
                                resetParcelNameForm();
                            }

                            if ($("#service_parcel_type_id").val() == parcel_type_id) {
                                resetParcelServiceForm();
                            }

                            get_parcel_types();

                        } else {
                            salert("Error", response.message, "error");
                        }
                    },

                    error: function (xhr) {
                        console.log(xhr.responseText);
                        salert("Error", "Unable to delete parcel type.", "error");
                    }
                });
            }
        });
    });

    // parcel name management

    $("#parcel_name").on("input", function () {
        $(this).removeData("parcel_creditor_id");


        $("#parcel_name").autocomplete({

            source: function (request, response) {

                $.ajax({
                    url: "php/get_parcel_creditors_auto.php",
                    type: "GET",
                    data: {
                        term: request.term
                    },
                    dataType: "json",

                    success: function (result) {

                        if (result.status !== true) {
                            response([]);
                            return;
                        }

                        response($.map(result.data, function (item) {

                            return {
                                label: item.creditor_name,
                                value: item.creditor_name,
                                id: item.creditor_id
                            };

                        }));
                    },

                    error: function (xhr) {
                        console.log(xhr.responseText);
                        response([]);
                    }
                });
            },

            minLength: 2,

            select: function (event, ui) {

                $(this).data("parcel_creditor_id", ui.item.id);

                $(this).val(ui.item.value);

                return false;
            },

            change: function (event, ui) {

                if (!ui.item) {
                    $(this).removeData("parcel_creditor_id");
                }
            }

        });

    });

    $("#name_parcel_type_id").on("change", function () {

        let parcel_type_id = $(this).val();

        if (parcel_type_id) {
            get_parcel_names(parcel_type_id);
        } else {
            $("#parcel_names_tbody").empty();
        }
    });

    $("#saveParcelName").on("click", function () {

        let parcel_name_id = $("#parcel_name_id").val();
        let parcel_type_id = $("#name_parcel_type_id").val();
        let parcel_name = $("#parcel_name").val().trim();
        let parcel_creditor_id = $("#parcel_name").data("parcel_creditor_id");
        let status = $("#name_status").val();
        let parcel_name_endTime = $("#parcel_name_endTime").val();

        if (!parcel_type_id) {
            salert("Warning", "Parcel type is required.", "warning");
            return;
        }

        if (!parcel_name || !parcel_creditor_id) {
            salert("Warning", "Select a parcel name from suggestions.", "warning");
            return;
        }

        let formdata = new FormData();

        formdata.set("parcel_name_id", parcel_name_id);
        formdata.set("parcel_type_id", parcel_type_id);
        formdata.set("parcel_name", parcel_name);
        formdata.set("parcel_creditor", parcel_creditor_id);
        formdata.set("status", status);
        formdata.set("parcel_name_endTime", parcel_name_endTime);
        formdata.set("emp_id", current_user_id);

        if (parcel_name_id) {
            update_parcel_name(formdata);
        } else {
            insert_parcel_name(formdata);
        }
    });

    $("#parcel_names_tbody").on("click", ".edit_btn", function () {

        let row = $(this).closest("tr");

        let parcel_name_id = row.data("parcel_name_id");
        let parcel_type_id = row.data("parcel_type_id");
        let parcel_name = row.data("parcel_name");
        let parcel_creditor_id = row.data("parcel_creditor_id");
        let parcel_name_endTime = row.data("parcel_name_endtime");
        let status = row.data("status");

        $("#parcel_name_id").val(parcel_name_id);
        $("#name_parcel_type_id").val(parcel_type_id);
        $("#parcel_name").val(parcel_name);
        $("#parcel_name").data("parcel_creditor_id", parcel_creditor_id);
        $("#parcel_name_endTime").val(parcel_name_endTime);
        $("#name_status").val(status);

        $("#saveParcelName")
            .html('<i class="fa fa-save me-1"></i> Update Parcel Name')
            .prop("disabled", false);

        $("#cancelParcelName").removeClass("d-none");
    });

    $("#cancelParcelName").on("click", function () {
        resetParcelNameForm();
    });

    $("#parcel_names_tbody").on("click", ".delete_btn", function () {

        let row = $(this).closest("tr");

        let parcel_name_id = row.data("parcel_name_id");
        let parcel_type_id = row.data("parcel_type_id");

        if (!parcel_name_id) {
            salert("Warning", "Parcel name ID is missing.", "warning");
            return;
        }

        Swal.fire({
            title: "Are you sure?",
            text: "This will also delete all services linked to this parcel name.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, delete it!",
            cancelButtonText: "Cancel"
        }).then((result) => {

            if (result.isConfirmed) {

                $.ajax({
                    url: "php/delete_parcel_name.php",
                    type: "POST",
                    data: {
                        parcel_name_id: parcel_name_id
                    },
                    dataType: "json",

                    success: function (response) {

                        if (response.status === "success") {

                            salert("Success", response.message, "success");

                            // Clear edit form if the deleted record was being edited
                            if ($("#parcel_name_id").val() == parcel_name_id) {
                                resetParcelNameForm();
                            }

                            get_parcel_names(parcel_type_id);

                            // Clear service list if it was showing the deleted name
                            if ($("#service_parcel_name_id").val() == parcel_name_id) {
                                $("#service_parcel_name_id").val("");
                                get_parcel_services("");
                            }

                        } else {
                            salert("Error", response.message, "error");
                        }
                    },

                    error: function (xhr) {
                        console.log(xhr.responseText);
                        salert("Error", "Unable to delete parcel name.", "error");
                    }
                });
            }
        });
    });


    //parcel service management

    $("#parcel_service").on("input", function () {
        $(this).removeData("parcel_service_id");


        $("#parcel_service").autocomplete({

            source: function (request, response) {

                $.ajax({
                    url: "php/get_service_area_auto.php",
                    type: "GET",
                    data: {
                        term: request.term
                    },
                    dataType: "json",

                    success: function (result) {

                        if (result.status !== true) {
                            response([]);
                            return;
                        }

                        response($.map(result.data, function (item) {

                            return {
                                label: item.village + " - " + item.state_name,
                                value: item.village,
                                id: item.id
                            };

                        }));
                    },

                    error: function (xhr) {
                        console.log(xhr.responseText);
                        response([]);
                    }
                });
            },

            minLength: 2,

            select: function (event, ui) {

                $(this).data("parcel_service_id", ui.item.id);

                $(this).val(ui.item.value);

                return false;
            },

            change: function (event, ui) {

                if (!ui.item) {
                    $(this).removeData("parcel_service_id");
                }
            }

        });

    });

    $("#service_parcel_type_id").on("change", function () {

        let parcel_type_id = $(this).val();

        $("#service_parcel_name_id")
            .html('<option value="">Select parcel name</option>');

        $("#parcel_services_tbody").empty();
        $("#service_count").text("0");

        if (parcel_type_id) {
            get_parcel_names(parcel_type_id);
        }
    });

    $("#service_parcel_name_id").on("change", function () {

        let parcel_name_id = $(this).val();

        if (parcel_name_id) {
            get_parcel_services(parcel_name_id);
        } else {
            get_parcel_services("");
        }
    });

    $("#saveParcelService").on("click", function () {

        let parcel_service_id = $("#parcel_service_id").val();

        let parcel_type_id = $("#service_parcel_type_id").val();
        let parcel_name_id = $("#service_parcel_name_id").val();

        let parcel_service = $("#parcel_service").data("parcel_service_id");

        let service_status = $("#service_status").val();

        let office_location = $("#parcel_service_office_location").val().trim();
        let office_phone = $("#parcel_service_office_phone").val().trim();

        let parcel_endTime = $("#parcel_service_endTime").val();

        let emp_id = current_user_id;

        if (!parcel_type_id) {
            salert("Error", "Please select parcel type.", "error");
            return;
        }

        if (!parcel_name_id) {
            salert("Error", "Please select parcel name.", "error");
            return;
        }

        if (!parcel_service) {
            salert("Error", "Please select a service area from the suggestions.", "error");
            return;
        }

        if (!service_status) {
            salert("Error", "Please select status.", "error");
            return;
        }

        if (!emp_id) {
            salert("Error", "Employee ID is missing.", "error");
            return;
        }

        let formdata = new FormData();

        formdata.set("parcel_service_id", parcel_service_id);
        formdata.set("parcel_type_id", parcel_type_id);
        formdata.set("parcel_name_id", parcel_name_id);
        formdata.set("parcel_service", parcel_service);

        formdata.set("status", service_status);

        formdata.set("office_location", office_location);
        formdata.set("office_phone", office_phone);

        formdata.set("parcel_endTime", parcel_endTime);
        formdata.set("emp_id", emp_id);

        if (parcel_service_id) {
            update_parcel_service(formdata);
        } else {
            insert_parcel_service(formdata);
        }
    });

    $("#parcel_services_tbody").on("click", ".edit_btn", function () {

        let row = $(this).closest("tr");

        let parcel_service_id = row.data("parcel_service_id");
        let parcel_type_id = row.data("parcel_type_id");
        let parcel_name_id = row.data("parcel_name_id");

        let village_id = row.data("parcel_service");
        let service_name = row.data("parcel_service_name");

        let office_location = row.data("parcel_office_location");
        let office_phone = row.data("parcel_office_phone");
        let parcel_endTime = row.data("parcel_endtime");

        let status = row.data("status");

        $("#parcel_service_id").val(parcel_service_id);

        // Restore parcel type and load its names before selecting the name.
        $("#service_parcel_type_id").val(parcel_type_id);

        get_parcel_names(parcel_type_id, function () {

            $("#service_parcel_name_id").val(parcel_name_id);

            get_parcel_services(parcel_name_id);
        });

        $("#parcel_service")
            .val(service_name)
            .data("parcel_service_id", village_id);

        $("#parcel_service_office_location").val(office_location);
        $("#parcel_service_office_phone").val(office_phone);
        $("#parcel_service_endTime").val(parcel_endTime);

        $("#service_status").val(status);

        $("#saveParcelService").html('<i class="fa fa-save me-1"></i> Update Service');

        $("#parcel_service").focus();
    });

    $("#parcel_services_tbody").on("click", ".delete_btn", function () {

        let row = $(this).closest("tr");

        let parcel_service_id = row.data("parcel_service_id");

        if (!parcel_service_id) {
            salert("Warning", "Parcel service ID not found.", "warning");
            return;
        }

        Swal.fire({
            title: "Are you sure?",
            text: "You will not be able to recover this parcel service!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, delete it!",
            cancelButtonText: "Cancel"
        }).then((result) => {

            if (result.isConfirmed) {

                $.ajax({
                    url: "php/delete_parcel_service.php",
                    type: "POST",
                    data: {
                        parcel_service_id: parcel_service_id
                    },
                    dataType: "json",

                    success: function (response) {

                        if (response.status === "success") {

                            salert("Success", response.message, "success");

                            let parcel_name_id = $("#service_parcel_name_id").val();

                            get_parcel_services('');

                        } else {

                            salert("Error", response.message, "error");
                        }
                    },

                    error: function (xhr) {
                        console.log(xhr.responseText);
                        salert("Error", "Unable to delete parcel service.", "error");
                    }
                });
            }
        });
    });

    $("#cancelParcelService").on("click", function () {
        resetParcelServiceForm();
    });

});

// Parcel Types Management Functions
function resetParcelTypeForm() {

    $("#parcel_type_id").val("");
    $("#parcel_type").val("").prop("disabled", false);
    $("#parcel_type_status").val("Active");

    $("#saveParcelType").html('<i class="fa fa-plus me-1"></i> Save Parcel Type').prop("disabled", false);
}

function insert_parcel_type(formdata) {

    $("#saveParcelType").prop("disabled", true);

    $.ajax({
        url: "php/insert_parcel_type.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", response.message, "success");

                resetParcelTypeForm();
                get_parcel_types();

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to save parcel type.", "error");
        },

        complete: function () {
            $("#saveParcelType").prop("disabled", false);
        }
    });
}

function update_parcel_type(formdata) {

    $("#saveParcelType").prop("disabled", true);

    $.ajax({
        url: "php/update_parcel_type.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", response.message, "success");

                resetParcelTypeForm();
                get_parcel_types();

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to update parcel type.", "error");
        },

        complete: function () {
            $("#saveParcelType").prop("disabled", false);
        }
    });
}

function get_parcel_types() {

    $.ajax({
        url: "php/get_parcel_types.php",
        type: "POST",
        dataType: "json",

        success: function (response) {

            if (!response.status) {
                salert("Error", response.message, "error");
                return;
            }

            let parcel_types = response.data || [];

            $("#parcel_types_tbody").empty();

            // Clear dropdowns before loading
            $("#name_parcel_type_id, #service_parcel_type_id").html(
                '<option value="">Select parcel type</option>'
            );

            $("#type_count").text(parcel_types.length);

            if (parcel_types.length === 0) {

                $("#parcel_types_tbody").html(`
                    <tr>
                        <td colspan="4" class="text-center text-muted py-3">
                            No parcel types found.
                        </td>
                    </tr>
                `);

                $("#parcel_names_tbody").html(`
                    <tr>
                        <td colspan="4" class="text-center text-muted py-3">
                            No parcel names found.
                        </td>
                    </tr>
                `);

                $("#parcel_services_tbody").html(`
                    <tr>
                        <td colspan="3" class="text-center text-muted py-3">
                            No parcel services found.
                        </td>
                    </tr>
                `);

                $("#name_count, #service_count").text("0");

                return;
            }

            parcel_types.forEach(function (item, index) {

                let statusBadge = item.status === "Active"
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-secondary">Inactive</span>';

                let parcelType = $("<div>").text(item.parcel_type || "").html();

                $("#parcel_types_tbody").append(`
                    <tr
                        data-parcel_type_id="${item.parcel_type_id}"
                        data-parcel_type="${parcelType}"
                        data-status="${item.status}">

                        <td>${index + 1}</td>

                        <td>${parcelType}</td>

                        <td>${statusBadge}</td>

                        <td class="text-center text-nowrap">

                            <button type="button"
                                class="btn btn-warning btn-sm edit_btn">
                                <i class="fa fa-edit"></i>
                            </button>

                            <button type="button"
                                class="btn btn-danger btn-sm delete_btn">
                                <i class="fa fa-trash"></i>
                            </button>

                        </td>
                    </tr>
                `);

                // Only active types can be selected for new names/services
                if (item.status === "Active") {

                    let option = `
                        <option value="${item.parcel_type_id}">
                            ${parcelType}
                        </option>
                    `;

                    $("#name_parcel_type_id").append(option);
                    $("#service_parcel_type_id").append(option);
                }

            });

            // Load parcel names after types are loaded
            get_parcel_names("");
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch parcel types.", "error");
        }
    });
}

// Parcel Names Management Functions

function resetParcelNameForm() {

    $("#parcel_name_id").val("");
    $("#name_parcel_type_id").val("");
    $("#parcel_name").val("").data("parcel_creditor_id", "").prop("disabled", false);
    $("#parcel_name_endTime").val("");
    $("#name_status").val("Active");

    $("#saveParcelName").html('<i class="fa fa-plus me-1"></i> Save Parcel Name').prop("disabled", false);

}

function insert_parcel_name(formdata) {

    $("#saveParcelName").prop("disabled", true);

    $.ajax({
        url: "php/insert_parcel_name.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", response.message, "success");

                let typeId = $("#name_parcel_type_id").val();

                resetParcelNameForm();

                get_parcel_names('');

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to save parcel name.", "error");
        },

        complete: function () {
            $("#saveParcelName").prop("disabled", false);
        }
    });
}

function update_parcel_name(formdata) {

    $("#saveParcelName").prop("disabled", true);

    $.ajax({
        url: "php/update_parcel_name.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", response.message, "success");

                let typeId = $("#name_parcel_type_id").val();

                resetParcelNameForm();

                get_parcel_names('');

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to update parcel name.", "error");
        },

        complete: function () {
            $("#saveParcelName").prop("disabled", false);
        }
    });
}

function get_parcel_names(parcel_type_id = "", callback = null) {

    $.ajax({
        url: "php/get_parcel_names.php",
        type: "POST",
        data: {
            parcel_type_id: parcel_type_id
        },
        dataType: "json",

        success: function (response) {

            if (!response.status) {
                salert("Error", response.message, "error");
                return;
            }

            let parcel_names = response.data || [];

            $("#parcel_names_tbody").empty();

            // Populate service panel's parcel name dropdown
            $("#service_parcel_name_id").html(
                '<option value="">Select parcel name</option>'
            );

            if (parcel_names.length === 0) {

                $("#parcel_names_tbody").html(`
                    <tr>
                        <td colspan="4" class="text-center text-muted py-3">
                            No parcel names found.
                        </td>
                    </tr>
                `);

                $("#parcel_services_tbody").html(`
                    <tr>
                        <td colspan="3" class="text-center text-muted py-3">
                            No parcel services found.
                        </td>
                    </tr>
                `);

                $("#service_count").text("0");

                if (typeof callback === "function") {
                    callback();
                }

                return;
            }

            parcel_names.forEach(function (item, index) {

                let statusBadge = item.status === "Active"
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-secondary">Inactive</span>';

                let parcelName = $("<div>").text(item.parcel_name || "").html();
                let parcelType = $("<div>").text(item.parcel_type_name || "").html();
                let endTime = item.parcel_endTime
                    ? new Date("1970-01-01T" + item.parcel_endTime).toLocaleTimeString("en-IN", {
                        hour: "2-digit",
                        minute: "2-digit",
                        hour12: true
                    })
                    : "";

                $("#parcel_names_tbody").append(`
                    <tr
                        data-parcel_name_id="${item.parcel_name_id}"
                        data-parcel_type_id="${item.parcel_type_id}"
                        data-parcel_name="${parcelName}"
                        data-parcel_creditor_id="${item.parcel_creditor}"
                        data-parcel_name_endTime="${item.parcel_endTime}"
                        data-status="${item.status}">

                        <td>${index + 1}</td>

                        <td>
                            <div class="fw-semibold">${parcelName}</div>
                            ${endTime ? `<small class="text-muted">End: ${endTime}</small>` : ""}
                        </td>

                        <td>
                            <small class="text-muted d-block">
                                Type: ${parcelType}
                            </small>
                            ${statusBadge}
                        </td>

                        <td class="text-center text-nowrap">

                            <button type="button"
                                class="btn btn-warning btn-sm edit_btn">
                                <i class="fa fa-edit"></i>
                            </button>

                            <button type="button"
                                class="btn btn-danger btn-sm delete_btn">
                                <i class="fa fa-trash"></i>
                            </button>

                        </td>
                    </tr>
                `);

                // Only active parcel names can be selected for services
                if (item.status === "Active") {

                    $("#service_parcel_name_id").append(`
                        <option value="${item.parcel_name_id}">
                            ${parcelName}
                        </option>
                    `);
                }
            });

            get_parcel_services("");

            $("#name_count").text(parcel_names.length);

            if (typeof callback === "function") {
                callback();
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch parcel names.", "error");
        }
    });
}

// Parcel service management functions

function resetParcelServiceForm() {

    $("#parcel_service_id").val("");

    $("#service_parcel_type_id").val("");
    $("#service_parcel_name_id").html('<option value="">Select parcel name</option>').val("");

    $("#parcel_service").val("").removeData("parcel_service_id").prop("disabled", false);

    $("#service_status").val("Active");

    $("#parcel_service_office_location").val("");
    $("#parcel_service_office_phone").val("");
    $("#parcel_service_endTime").val("");

    $("#saveParcelService").html('<i class="fa fa-plus me-1"></i> Save Service').prop("disabled", false);

    $("#cancelParcelService").prop("disabled", false);
}

function insert_parcel_service(formdata) {

    $("#saveParcelService").prop("disabled", true);

    $.ajax({
        url: "php/insert_parcel_service.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", response.message, "success");

                let parcel_name_id = $("#service_parcel_name_id").val();

                resetParcelServiceForm();

                get_parcel_services('');

            } else {

                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to save parcel service.", "error");
        },

        complete: function () {
            $("#saveParcelService").prop("disabled", false);
        }
    });
}

function update_parcel_service(formdata) {

    $("#saveParcelService").prop("disabled", true);

    $.ajax({
        url: "php/update_parcel_service.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", response.message, "success");

                let parcel_name_id = $("#service_parcel_name_id").val();

                resetParcelServiceForm();

                get_parcel_services('');

            } else {

                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to update parcel service.", "error");
        },

        complete: function () {
            $("#saveParcelService").prop("disabled", false);
        }
    });
}

function get_parcel_services(parcel_name_id) {

    $.ajax({
        url: "php/get_parcel_services.php",
        type: "GET",
        data: {
            parcel_name_id: parcel_name_id
        },
        dataType: "json",

        success: function (response) {


            if (!response.status) {
                salert("Error", response.message, "error");
                return;
            }

            let parcel_services = response.data || [];

            $("#parcel_services_tbody").empty();

            $("#service_count").text(parcel_services.length);

            if (parcel_services.length === 0) {

                $("#parcel_services_tbody").html(`
                    <tr>
                        <td colspan="3" class="text-center text-muted py-3">
                            No parcel services found.
                        </td>
                    </tr>
                `);

                return;
            }

            parcel_services.forEach(function (item, index) {

                let statusBadge = item.status === "Active"
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-secondary">Inactive</span>';

                let serviceName = $("<div>").text(item.parcel_service_name || "").html();
                let typeName = $("<div>").text(item.parcel_type || "").html();
                let name = $("<div>").text(item.parcel_name || "").html();

                let location = $("<div>").text(item.parcel_service_office_location || "").html();
                let phone = $("<div>").text(item.parcel_service_office_phone || "").html();
                let endTime = item.parcel_endTime
                    ? new Date("1970-01-01T" + item.parcel_endTime).toLocaleTimeString("en-IN", {
                        hour: "2-digit",
                        minute: "2-digit",
                        hour12: true
                    })
                    : "";

                $("#parcel_services_tbody").append(`
                    <tr
                        data-parcel_service_id="${item.parcel_service_id}"
                        data-parcel_service="${item.parcel_service}"
                        data-parcel_service_name="${serviceName}"
                        data-parcel_type_id="${item.parcel_type_id}"
                        data-parcel_name_id="${item.parcel_name_id}"
                        data-parcel_office_location="${location}"
                        data-parcel_office_phone="${phone}"
                        data-parcel_endTime="${item.parcel_endTime}"
                        data-status="${item.status}">

                        <td>${index + 1}</td>

                        <td class="ps-3">
                            <div class="fw-semibold">${serviceName}</div>

                            ${location ? `<small class="text-muted d-block">${location}</small>` : ""}
                            ${phone ? `<small class="text-muted d-block">${phone}</small>` : ""}
                            ${endTime ? `<small class="text-muted d-block">End: ${endTime}</small>` : ""}
                        </td>

                        <td>
                            <small class="text-muted d-block">
                                Type: ${typeName}
                            </small>
                            <small class="text-muted d-block">
                                Name: ${name}
                            </small>
                            ${statusBadge}
                        </td>

                        <td class="text-end pe-3 text-nowrap">

                            <button type="button"
                                class="btn btn-warning btn-sm edit_btn">
                                <i class="fa fa-edit"></i>
                            </button>

                            <button type="button"
                                class="btn btn-danger btn-sm delete_btn">
                                <i class="fa fa-trash"></i>
                            </button>

                        </td>
                    </tr>
                `);

            });

        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch parcel services.", "error");
        }
    });
}

//Countries, States and Areas Management Functions

function resetCountryForm() {
    $("#country_id").val("");
    $("#country_name").val("").prop("disabled", false);
    $("#country_status").val("Active");

    $("#addCountry")
        .html('<i class="fa fa-plus"></i> Add')
        .prop("disabled", false);
}

function resetStateForm() {

    $("#country_select").val("");
    $("#state_id").val("");
    $("#state_name").val("").prop("disabled", false);
    $("#state_status").val("Active");
    $("#addState").html('<i class="fa fa-plus"></i> Add')
        .prop("disabled", false);
}

function resetAreaForm() {

    $("#area_id").val("");
    $("#state_select").val("");
    $("#area_name").val("").prop("disabled", false);
    $("#area_status").val("Active");
    $("#addArea").html('<i class="fa fa-plus"></i> Add Area')
        .prop("disabled", false);
}


function get_countries() {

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

            $("#country_list_tbody").empty();

            $("#country_select").html(
                '<option value="">Select country</option>'
            );

            if (countries.length === 0) {

                $("#country_list_tbody").html(`
                    <tr>
                        <td colspan="4" class="text-center text-muted">
                            No countries found.
                        </td>
                    </tr>
                `);

                return;
            }

            countries.forEach(function (country, index) {

                let escapedCountry =
                    $("<div>").text(country.country).html();

                let statusBadge = country.status === "Active"
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-secondary">Inactive</span>';

                $("#country_list_tbody").append(`
                    <tr
                        data-country_id="${country.country_id}"
                        data-country="${escapedCountry}"
                        data-status="${country.status}">

                        <td>${index + 1}</td>
                        <td>${escapedCountry}</td>
                        <td>${statusBadge}</td>

                        <td class="text-center text-nowrap">

                            <button type="button"
                                class="btn btn-warning btn-sm edit_btn">
                                <i class="fa fa-edit"></i>
                            </button>

                            <button type="button"
                                class="btn btn-danger btn-sm delete_btn">
                                <i class="fa fa-trash"></i>
                            </button>

                        </td>
                    </tr>
                `);

                if (country.status === "Active") {
                    $("#country_select").append(`
                        <option value="${country.country_id}">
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

function insert_country(formdata) {

    $("#addCountry").prop("disabled", true);

    $.ajax({
        url: "php/insert_country.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", response.message, "success");

                resetCountryForm();
                get_countries();

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to save country.", "error");
        },

        complete: function () {
            $("#addCountry").prop("disabled", false);
        }
    });
}

function update_country(formdata) {

    $("#addCountry").prop("disabled", true);

    $.ajax({
        url: "php/update_country.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", response.message, "success");

                resetCountryForm();
                get_countries();

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to update country.", "error");
        },

        complete: function () {
            $("#addCountry").prop("disabled", false);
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

            $("#state_list_tbody").empty();

            $("#state_select").html(
                '<option value="">Select state</option>'
            );

            if (states.length === 0) {

                $("#state_list_tbody").html(`
                        <tr>
                            <td colspan="4" class="text-center text-muted">
                                No states found.
                            </td>
                        </tr>
                    `);

                $("#area_list_tbody").html(`
                        <tr>
                            <td colspan="5" class="text-center text-muted">
                                No areas found.
                            </td>
                        </tr>
                    `);

                return;
            }

            states.forEach(function (state, index) {

                let statusBadge = state.status === "Active"
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-secondary">Inactive</span>';

                $("#state_list_tbody").append(`
                        <tr data-state_id="${state.state_id}"
                            data-state="${$("<div>").text(state.state).html()}"
                            data-status="${state.status}"
                            data-country_id="${state.country_id}" >

                            <td>${index + 1}</td>
                            <td>${$("<div>").text(state.state).html()}</td>
                            <td>${statusBadge}</td>

                            <td class="text-center text-nowrap">

                                <button type="button"
                                    class="btn btn-warning btn-sm edit_btn">
                                    <i class="fa fa-edit"></i>
                                </button>

                                <button type="button"
                                    class="btn btn-danger btn-sm delete_btn">
                                    <i class="fa fa-trash"></i>
                                </button>

                            </td>
                        </tr>
                    `);

                $("#state_select").append(`
                        <option value="${state.state_id}">
                            ${$("<div>").text(state.state).html()}
                        </option>
                    `);

            });

            // Load all areas initially
            get_areas("");
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch states.", "error");
        }
    });
}

function insert_state(formdata) {

    $("#addState").prop("disabled", true);

    $.ajax({
        url: "php/insert_state.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", "State added successfully.", "success");

                resetStateForm();
                get_states();

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to save state.", "error");
        },

        complete: function () {
            $("#addState").prop("disabled", false);
        }
    });
}

function update_state(formdata) {
    $("#addState").prop("disabled", true);

    $.ajax({
        url: "php/update_state.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", "State updated successfully.", "success");

                resetStateForm();
                get_states();

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to update state.", "error");
        },

        complete: function () {
            $("#addState").prop("disabled", false);
        }
    });
}

function get_areas(state_id) {

    $.ajax({
        url: "php/get_villages.php",
        type: "POST",
        data: {
            state_id: state_id
        },
        dataType: "json",

        success: function (response) {

            if (!response.status) {
                salert("Error", response.message, "error");
                return;
            }

            $("#area_list_tbody").empty();

            if (response.data.length === 0) {

                $("#area_list_tbody").html(`
                        <tr>
                            <td colspan="5" class="text-center text-muted">
                                No areas found.
                            </td>
                        </tr>
                    `);

                return;
            }

            response.data.forEach(function (area, index) {

                let statusBadge = area.status === "Active"
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-secondary">Inactive</span>';

                $("#area_list_tbody").append(`
                        <tr data-state_id="${area.state_id}"
                            data-area_id="${area.id}"
                            data-village="${$("<div>").text(area.village).html()}"
                            data-status="${area.status}">

                            <td>${index + 1}</td>
                            <td>${$("<div>").text(area.village).html()}</td>
                            <td>${$("<div>").text(area.state_name ?? "").html()}</td>
                            <td>${statusBadge}</td>

                            <td class="text-center text-nowrap">

                                <button type="button"
                                    class="btn btn-warning btn-sm edit_btn">
                                    <i class="fa fa-edit"></i>
                                </button>

                                <button type="button"
                                    class="btn btn-danger btn-sm delete_btn">
                                    <i class="fa fa-trash"></i>
                                </button>

                            </td>
                        </tr>
                    `);

            });
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to fetch areas.", "error");
        }
    });
}

function insert_village(formdata) {

    $("#addArea").prop("disabled", true);

    $.ajax({
        url: "php/insert_village.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", "Area added successfully.", "success");

                resetAreaForm();
                get_areas($("#state_select").val());

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to save area.", "error");
        },

        complete: function () {
            $("#addArea").prop("disabled", false);
        }
    });
}

function update_village(formdata) {

    $("#addArea").prop("disabled", true);

    $.ajax({
        url: "php/update_village.php",
        type: "POST",
        data: formdata,
        dataType: "json",
        processData: false,
        contentType: false,

        success: function (response) {

            if (response.status === "success") {

                salert("Success", "Area updated successfully.", "success");

                resetAreaForm();
                get_areas($("#state_select").val());

            } else {
                salert("Error", response.message, "error");
            }
        },

        error: function (xhr) {
            console.log(xhr.responseText);
            salert("Error", "Unable to update area.", "error");
        },

        complete: function () {
            $("#addArea").prop("disabled", false);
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