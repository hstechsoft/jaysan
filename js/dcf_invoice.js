
var urlParams = new URLSearchParams(window.location.search);
var phone_id = urlParams.get('phone_id');
var current_user_id = localStorage.getItem("ls_uid");
var current_user_name = localStorage.getItem("ls_uname");
var dcf_id1 = 0;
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

  console.log(getIndianDateTime());


  $("#dcf_search").on("keyup", function () {
    const value = $(this).val().toLowerCase();

    $("#dcf_list tr").each(function () {
      const rowText = $(this).text().toLowerCase();
      $(this).toggle(rowText.indexOf(value) !== -1);
    });

    $("#dcf_list_mobile_view li").each(function () {
      const rowText = $(this).text().toLowerCase();
      $(this).toggle(rowText.indexOf(value) !== -1);
    });
  });
  check_login();

  $("#unamed").text(localStorage.getItem("ls_uname"))


  get_dcf()


  $('#dcf_list').on('click', 'button', function () {
    document.getElementById("dcf_report").scrollIntoView({
      behavior: "smooth"
    });
    $("#price_list_btn").val($(this).val());
    get_dcf_details($(this).val())
  })
  $('#dcf_list_mobile_view').on('click', 'button', function () {
    document.getElementById("dcf_report").scrollIntoView({
      behavior: "smooth"
    });
    $("#price_list_btn").val($(this).val());
    get_dcf_details($(this).val())
  })

  $('#price_list_btn').on('click', function () {
    var dcf_id = $(this).val();
    if (dcf_id) {
      get_dcf_sub_type_price(dcf_id);
      document.getElementById("dcf_report").scrollIntoView({
        behavior: "smooth"
      });
    }
  });

  $('#print_button').on('click', function () {
    print()

  });



  $("#dcf_report").on("dblclick", ".sales_order_price_list", function () {

    var subtype_ids = $(this).data("subtype_ids");
    var customer_id = $(this).data("customer_id");

    // Convert subtype IDs to array if they are comma-separated
    if (typeof subtype_ids === "string") {
      subtype_ids = subtype_ids
        .replace(/[()]/g, "")
        .split(",")
        .map(function (id) {
          return parseInt(id.trim(), 10);
        })
        .filter(function (id) {
          return !isNaN(id);
        });
    }

    console.log("Subtype IDs:", subtype_ids);
    console.log("Customer ID:", customer_id);

    if (!subtype_ids || subtype_ids.length === 0 || !customer_id) {
      salert("Warning", "Invalid subtype IDs or customer ID", "warning");
      return;
    }

    get_price_list(subtype_ids, customer_id);
  });


  // Close card
  $("#closePriceListCard").on("click", function () {
    $("#priceListCard").hide();
  });

  $('#approve_button').on('click', function () {
    submit_dcf_invoice()

  });

});
function submit_dcf_invoice() {

  $("#print_invoice_by").html(current_user_name + " (" + getIndianDateTime() + ")")
  $("#print_invoice_no").html($('#invoice_no').val())
  $("#print_driver").html($('#transport_driver').val())
  $("#print_vno").html($('#transport_vno').val())


  $.ajax({
    url: "php/update_dcf_invoice.php",
    type: "post", //send it through get method
    data: {
      dcf_invoice_by: current_user_id,
      dcf_id: dcf_id1,
      dcf_report: $('#dcf_report').html(),
      dcf_invoice_no: $('#invoice_no').val(),
      transport_driver: $('#transport_driver').val(),
      transport_vno: $('#transport_vno').val(),

    },
    success: function (response) {


      if (response.trim() == "ok") {
        $("#approve_button").prop("disabled", true);
        get_dcf()
        shw_toast("Success", "Invoice Updated", "success")
        $('#invoice_no').val("")
        $('#transport_driver').val("")
        $('#transport_vno').val("")
        $('#dcf_report').html("")
      }
      else if (response.trim() == "0 result") {


      }





    },
    error: function (xhr) {
      //Do Something to handle error
    }
  });




}




// Format currency
function formatPrice(value) {

  value = parseFloat(value);

  if (isNaN(value)) {
    value = 0;
  }

  return "₹" + value.toLocaleString("en-IN", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
}


// Escape HTML
function escapePriceHTML(value) {

  return $("<div>")
    .text(value == null ? "-" : String(value))
    .html();
}


// Fetch price list
function get_price_list(subtype_ids, customer_id) {

  $("#priceListCard").show();

  $("#priceCardLoading").show();
  $("#priceCardContent").hide();
  $("#priceCardError").hide();

  $("#priceSubtypeList").html("");

  $.ajax({

    url: "php/get_price_list.php",

    type: "POST",

    dataType: "json",

    data: {
      subtype_ids: subtype_ids.join(","),
      cus_id: customer_id
    },

    success: function (response) {

      $("#priceCardLoading").hide();

      console.log("Price List Response:", response);

      if (response.status !== "success") {

        $("#priceCardError")
          .text(response.message || "Unable to fetch price list")
          .show();

        return;
      }

      var price_list = response.price_list || [];

      if (price_list.length === 0) {

        $("#priceCardError")
          .text("No price details found for the selected subtypes.")
          .show();

        return;
      }

      $("#priceCardContent").show();

      $("#priceCardSubtitle").text(
        response.customer.cus_name
      );

      render_price_list(price_list);
    },

    error: function (xhr) {

      $("#priceCardLoading").hide();

      console.error(xhr.responseText);

      $("#priceCardError")
        .text("Failed to load price details. Please try again.")
        .show();
    }
  });
}


// Render price list
function render_price_list(price_list) {

  /*
   * Common product / model / type details
   *
   * These fields need to be supplied by the PHP API.
   */

  var first = price_list[0];

  $("#priceProductName").text(
    first.product_name || "-"
  );

  $("#priceModelName").text(
    first.model_name || "-"
  );

  $("#priceTypeName").text(
    first.type_name || "-"
  );

  var common = first.subgroup_price_details || {};

  $("#priceCommonMRP").text(
    "MRP: " + formatPrice(common.mrp)
  );

  $("#priceCommonMin").text(
    "Min: " + formatPrice(common.min_price)
  );

  $("#priceCommonMax").text(
    "Max: " + formatPrice(common.max_price)
  );

  $("#priceSubtypeCount").text(price_list.length);


  var html = "";

  price_list.forEach(function (item) {

    var subtype_name = escapePriceHTML(
      item.subtype_name
    );

    var is_reduce = parseInt(item.is_reduce, 10);

    var subtype_price_details =
      item.subgroup_subtype_price_details || {};

    var price = subtype_price_details.price;

    // Use the subgroup price if available;
    // otherwise use the original subtype price.
    if (price === null || price === undefined || price === "") {
      price = item.main_price;
    }

    var discount = subtype_price_details.discount;

    if (discount === null || discount === undefined || discount === "") {
      discount = item.main_discount;
    }

    var price_html = "";

    if (is_reduce === 0) {

      price_html =
        '<span class="badge price-badge-increase">' +
        '+ ' + formatPrice(price) +
        '</span>';

    } else if (is_reduce === 1) {

      price_html =
        '<span class="badge price-badge-reduce">' +
        '- ' + formatPrice(price) +
        '</span>';

    } else {

      price_html =
        '<span class="badge bg-secondary">' +
        formatPrice(price) +
        '</span>';
    }


    // Discount badge
    var discount_html = "";

    if (discount !== null &&
      discount !== undefined &&
      discount !== "" &&
      parseFloat(discount) > 0) {

      discount_html =
        '<span class="badge price-badge-discount">' +
        '<i class="bi bi-tag-fill"></i> ' +
        'Discount: ' + escapePriceHTML(discount) + '%' +
        '</span>';
    }


    html +=
      '<div class="price-subtype-item">' +

      '<div class="price-subtype-name">' +
      subtype_name +
      '</div>' +

      '<div class="price-subtype-badges">' +

      price_html +

      discount_html +

      '</div>' +

      '</div>';
  });


  $("#priceSubtypeList").html(html);
}


function get_dcf_details(dcf_id) {


  $.ajax({
    url: "php/get_dcf_details.php",
    type: "get", //send it through get method
    data: {
      dcf_id: dcf_id

    },
    success: function (response) {

      console.log(response);

      if (response.trim() != "error") {

        if (response.trim() != "0 result") {
          $("#approve_button").prop("disabled", false);
          var obj = JSON.parse(response);
          var count = 0


          obj.forEach(function (obj) {



            count = count + 1;
            $('#dcf_report').html(obj.dcf_report)

            if (obj.sts == "invoice" || obj.sts == "delivery") {
              $(".dcf-watermark")
                .html(`<i class="fa-solid fa-thumbs-up me-2"></i>DCF APPROVED`)
                .css("color", "rgb(17 200 8 / 42%)");
            }

            dcf_id1 = obj.dcf_id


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


// function get_dcf() {


//   $.ajax({
//     url: "php/get_dcf.php",
//     type: "get", //send it through get method
//     data: {
//       sts: "invoice",

//     },
//     success: function (response) {

//       console.log(response);
//       $('#dcf_list').empty();
//       $('#dcf_list_mobile_view').empty();
//       $('#dcf_report').empty();
//       if (response.trim() != "error") {

//         if (response.trim() != "0 result") {

//           var obj = JSON.parse(response);
//           var count = 0

//           obj.sort(function(a, b){
//             return parseInt(b.dcf_id) - (a.dcf_id);
//           })


//           obj.forEach(function (obj) {
//             count = count + 1;
//             $('#dcf_list').append("<tr><td>" + count + "</td><td>" + obj.dcf_id + "</td><td>" + obj.order_no + "</td><td>" + obj.dated + "</td><td>" + obj.emp_name + "</td><td>" + obj.consignee + "</td><td> <button class='btn btn-sm btn-primary' value='" + obj.dcf_id + "'>View</button></td></tr>")

//             $('#dcf_list_mobile_view').append("<li class='list-group-item d-md-none'> <div class='d-block justify-content-between align-items-center'> <div> <p><strong>DCF ID:</strong> " + obj.dcf_id + "<strong>Sale order/no:</strong> " + obj.order_no + "</p><br><strong>Date:</strong> " + obj.dated + "<br><strong>Employee:</strong> " + obj.emp_name + "<br><strong>Consignee:</strong> " + obj.consignee + "</div> <button class='btn btn-sm btn-primary mt-2 p-1 float-end' value='" + obj.dcf_id + "' style='font-size:10px'>View</button> </div> </li>");
//           });

//           get_dcf_details($('#dcf_list tr:first').find("button").val() || $("#dcf_list_mobile_view li:first").find("button").val())

//         }
//         else {
//           // $("#@id@") .append("<td colspan='5' scope='col'>No Data</td>");

//         }
//       }





//     },
//     error: function (xhr) {
//       //Do Something to handle error
//     }
//   });




// }

function get_dcf() {

  $.ajax({
    url: "php/get_dcf.php",
    type: "GET",
    data: {
      sts: "invoice"
    },
    dataType: "json",


    success: function (response) {

      console.log(response);

      $('#dcf_list').empty();
      $('#dcf_list_mobile_view').empty();

      if (Array.isArray(response) && response.length > 0) {

        var count = 0;

        response.sort(function (a, b) {
          return parseInt(b.dcf_id) - parseInt(a.dcf_id);
        });

        response.forEach(function (item) {

          count++;

          let quotationIds = item.quotation_ids || '-';
          let quotationNos = item.quotation_no || '-';

          $('#dcf_list').append(`
                <tr>
                    <td>${count}</td>
                    <td>
                      ${item.dcf_id}
                    </td>
                    <td>${item.order_no || '-'}<br>
                         ${quotationNos != '-' ? `<strong>Quotation No:</strong> ${quotationNos}<br>` : ''}</td>
                    <td>${item.dated}</td>
                    <td>${item.emp_name}</td>
                    <td>${item.consignee}</td>
                    <td>
                        <button class="btn btn-sm btn-primary" value="${item.dcf_id}">
                            View
                        </button>
                    </td>
                </tr>
            `);

          $('#dcf_list_mobile_view').append(`
                <li class="list-group-item d-md-none">
                    <strong>DCF ID:</strong> ${item.dcf_id}<br>
                    <strong>Sales Order No:</strong> ${item.order_no || '-'}<br>
                    ${quotationNos != '-' ? `<strong>Quotation No:</strong> ${quotationNos}<br>` : ''}
                    <strong>Date:</strong> ${item.dated}<br>
                    <strong>Employee:</strong> ${item.emp_name}<br>
                    <strong>Consignee:</strong> ${item.consignee}<br>
                    <button class="btn btn-sm btn-primary mt-2"
                        value="${item.dcf_id}">
                        View
                    </button>
                </li>
            `);

        });

        get_dcf_details(
          $('#dcf_list tr:first').find('button').val()
        );

      } else {

        $('#dcf_list').append(
          "<tr><td colspan='7' class='text-center'>No Data</td></tr>"
        );

      }
    },

    error: function (xhr) {
      console.error("AJAX Error:", xhr.responseText);
    }
  });
}




function print() {



  $('#dcf_report').printThis({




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


  swal({
    title: title,
    text: text,
    icon: icon,
  });
}



function millis_to_date(millis) {
  var d = new Date(millis); // Parameter should be long value


  return d.toLocaleString('en-GB');

}
function getIndianDateTime() {
  let date = new Date();
  let indianOffset = 5.5 * 60 * 60 * 1000;
  let utc = date.getTime() + (date.getTimezoneOffset() * 60000);
  let indianDate = new Date(utc + indianOffset);

  let day = indianDate.getDate().toString().padStart(2, '0');
  let month = (indianDate.getMonth() + 1).toString().padStart(2, '0');
  let year = indianDate.getFullYear();

  let hours = indianDate.getHours();
  let minutes = indianDate.getMinutes().toString().padStart(2, '0');
  let seconds = indianDate.getSeconds().toString().padStart(2, '0');

  let ampm = hours >= 12 ? 'PM' : 'AM';
  hours = hours % 12 || 12; // Convert 0 to 12
  hours = hours.toString().padStart(2, '0');

  return `${day}-${month}-${year} ${hours}:${minutes}:${seconds} ${ampm}`;
}




