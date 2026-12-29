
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
    get_dcf_details($(this).val());
  })
  $('#dcf_list_mobile_view').on('click', 'button', function () {
    document.getElementById("dcf_report").scrollIntoView({
      behavior: "smooth"
    });
    get_dcf_details($(this).val());
  })


  $('#print_button').on('click', function () {
    print()

  });

  $('#approve_button').on('click', function () {
    approve_dcf_pay()

  });

});
function approve_dcf_pay() {

  $("#print_payment_confirm_by").html(current_user_name + " (" + getIndianDateTime() + ")")

  $("#dcf_report").find("td").find(".fa-thumbs-down").after("approved by -" + current_user_name);

  $.ajax({
    url: "php/approve_dcf_pay.php",
    type: "post", //send it through get method
    data: {
      dcf_pay_verify: current_user_id,
      dcf_id: dcf_id1,
      dcf_report: $('#dcf_report').html()

    },
    success: function (response) {


      if (response.trim() == "ok") {
        $('#dcf_report').html("")
        get_dcf()
        shw_toast("Success", "DCF Approved", "success")
        $("#approve_button").prop("disabled", true);
      }





    },
    error: function (xhr) {
      //Do Something to handle error
    }
  });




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

            if (obj.sts == "invoice") {
              alert(obj.sts)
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

//       sts: "HOD",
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
//             return parseInt(b.dcf_id) - parseInt(a.dcf_id);
//           })

//           obj.forEach(function (obj) {
//             count = count + 1;
//             $('#dcf_list').append("<tr><td>" + count + "</td><td>" + obj.dcf_id + "</td><td>" + obj.order_no + "</td><td>" + obj.dated + "</td><td>" + obj.emp_name + "</td><td>" + obj.consignee + "</td><td> <button class='btn btn-sm btn-primary' value='" + obj.dcf_id + "'>View</button></td></tr>")

//             $("#dcf_list_mobile_view").append("<li class='list-group-item d-md-none'> <div class='d-block justify-content-between align-items-center'> <div>  <p><strong>DCF ID:</strong> " + obj.dcf_id + "<strong>Sale order/no:</strong> " + obj.order_no + "</p><br><strong>Employee:</strong> " + obj.emp_name + "<br><strong>Consignee:</strong> " + obj.consignee + "</div> <button class='btn btn-sm btn-primary mt-2 p-1 float-end' value='" + obj.dcf_id + "' style='font-size:10px'>View</button> </div> </li>");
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
      sts: "HOD"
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
                         ${quotationNos != '-' ? `<strong>Quotation No:</strong> ${quotationNos}` : ''}</td>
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