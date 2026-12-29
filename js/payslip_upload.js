var urlParams = new URLSearchParams(window.location.search);
var phone_id = urlParams.get('phone_id');
$(document).ready(function () {
    check_login();
    $("#upload_btn").click(function () {
        Upload()
    });
});


function check_login() {

    if (localStorage.getItem("logemail") == null && phone_id == null) {
        window.location.replace("login.html");
    }
    else if (localStorage.getItem("logemail") == null && phone_id != null) {
        get_current_userid_byphoneid();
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



                obj.forEach(function (obj) {
                    current_user_id = obj.emp_id;
                    current_user_name = obj.emp_name;
                });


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

// function Upload() {


//     var fileUpload = document.getElementById("fileUpload");
//     var regex = /^([a-zA-Z0-9\s_\\.\-:])+(.csv|.txt)$/;
//     if (regex.test(fileUpload.value.toLowerCase())) {
//         if (typeof (FileReader) != "undefined") {
//             var reader = new FileReader();
//             reader.onload = function (e) {
//                 var table = document.createElement("table");
//                 var rows = e.target.result.split("\n");

//                 // my code
//                 let uploadResponses = [];
//                 let completedUploads = 0;
//                 let totalEmployees = rows.filter(function (row) {

//                     let cells = row.split(",");

//                     return cells.some(function (cell) {
//                         return cell.replace(/^"(.*)"$/, '$1').trim() === "BASIC";
//                     });

//                 }).length;

//                 console.log("Total Employees:", totalEmployees);

//                 showUploadOverlay(totalEmployees);
//                 // my code end

//                 for (var i = 0; i < rows.length; i++) {
//                     var cells = rows[i].split(",");
//                     if (cells.length > 1) {
//                         var row = table.insertRow(-1);
//                         for (var j = 0; j < cells.length; j++) {
//                             var cell = row.insertCell(-1);
//                             var str = cells[j].replace(/^"(.*)"$/, '$1');
//                             if (str == "BASIC") {
//                                 var cells_v = rows[i].split(",");
//                                 var pay_month = cells_v[3].replace(/^"(.*)"$/, '$1');
//                                 console.log(pay_month);

//                                 cells_v = rows[i].split(",");
//                                 var emp_name = cells_v[6].replace(/^"(.*)"$/, '$1');
//                                 console.log(emp_name);


//                                 cells_v = rows[i].split(",");
//                                 var emp_id = cells_v[10].replace(/^"(.*)"$/, '$1');
//                                 console.log(emp_id);


//                                 cells_v = rows[i].split(",");
//                                 var fathername = cells_v[13].replace(/^"(.*)"$/, '$1');
//                                 console.log(fathername);

//                                 cells_v = rows[i].split(",");
//                                 var bank = cells_v[16].replace(/^"(.*)"$/, '$1');
//                                 console.log(bank);

//                                 cells_v = rows[i].split(",");
//                                 var bank_acno = cells_v[18].replace(/^"(.*)"$/, '$1');
//                                 console.log(bank_acno);


//                                 cells_v = rows[i].split(",");
//                                 var doj = cells_v[21].replace(/^"(.*)"$/, '$1');
//                                 console.log(doj);

//                                 cells_v = rows[i].split(",");
//                                 var dept = cells_v[24].replace(/^"(.*)"$/, '$1');
//                                 console.log(dept);

//                                 cells_v = rows[i].split(",");
//                                 var pfno = cells_v[27].replace(/^"(.*)"$/, '$1');
//                                 console.log(pfno);

//                                 cells_v = rows[i].split(",");
//                                 var dob = cells_v[30].replace(/^"(.*)"$/, '$1');
//                                 console.log(dob);

//                                 cells_v = rows[i].split(",");
//                                 var des = cells_v[33].replace(/^"(.*)"$/, '$1');
//                                 console.log(des);

//                                 cells_v = rows[i].split(",");
//                                 var esino = cells_v[36].replace(/^"(.*)"$/, '$1');
//                                 console.log(esino);

//                                 cells_v = rows[i].split(",");
//                                 var basic = cells_v[42].replace(/^"(.*)"$/, '$1');
//                                 console.log(basic);

//                                 cells_v = rows[i].split(",");
//                                 var pf = cells_v[44].replace(/^"(.*)"$/, '$1');
//                                 console.log(pf);

//                                 var cells_v1 = rows[i + 1].split(",");
//                                 var fda = cells_v1[42].replace(/^"(.*)"$/, '$1');
//                                 console.log(fda);

//                                 cells_v1 = rows[i + 1].split(",");
//                                 var ptax = cells_v1[44].replace(/^"(.*)"$/, '$1');
//                                 console.log(ptax);


//                                 var cells_v2 = rows[i + 2].split(",");
//                                 var vda = cells_v2[42].replace(/^"(.*)"$/, '$1');
//                                 console.log(vda);

//                                 cells_v2 = rows[i + 2].split(",");
//                                 var esi = cells_v2[44].replace(/^"(.*)"$/, '$1');
//                                 console.log(esi);



//                                 var cells_v3 = rows[i + 3].split(",");
//                                 var hra = cells_v3[42].replace(/^"(.*)"$/, '$1');
//                                 console.log(hra);

//                                 cells_v3 = rows[i + 3].split(",");
//                                 var advance = cells_v3[44].replace(/^"(.*)"$/, '$1');
//                                 console.log(advance);


//                                 var cells_v4 = rows[i + 4].split(",");
//                                 var otherallow = cells_v4[42].replace(/^"(.*)"$/, '$1');
//                                 console.log(otherallow);



//                                 cells_v = rows[i].split(",");
//                                 var esino = cells_v[36].replace(/^"(.*)"$/, '$1');
//                                 console.log(esino);

//                                 cells_v = rows[i].split(",");
//                                 var otamt = cells_v[46].replace(/^"(.*)"$/, '$1');
//                                 console.log(otamt);

//                                 cells_v = rows[i].split(",");
//                                 var grosspay = cells_v[48].replace(/^"(.*)"$/, '$1');
//                                 console.log(grosspay);

//                                 cells_v = rows[i].split(",");
//                                 var roundoff = cells_v[50].replace(/^"(.*)"$/, '$1');
//                                 console.log(roundoff);

//                                 cells_v = rows[i].split(",");
//                                 var total_dec = cells_v[52].replace(/^"(.*)"$/, '$1');
//                                 console.log(total_dec);

//                                 cells_v = rows[i].split(",");
//                                 var no_working_days = cells_v[55].replace(/^"(.*)"$/, '$1');
//                                 console.log(no_working_days);

//                                 cells_v = rows[i].split(",");
//                                 var total_leave = cells_v[58].replace(/^"(.*)"$/, '$1');
//                                 console.log(total_leave);

//                                 cells_v = rows[i].split(",");
//                                 var sal_days = cells_v[61].replace(/^"(.*)"$/, '$1');
//                                 console.log(sal_days);

//                                 cells_v = rows[i].split(",");
//                                 var netpay = cells_v[63].replace(/^"(.*)"$/, '$1');
//                                 console.log(netpay);


//                                 cells_v = rows[i + 1].split(",");
//                                 var attendance_days = cells_v[66].replace(/^"(.*)"$/, '$1');
//                                 console.log(attendance_days);

//                                 cells_v = rows[i + 1].split(",");
//                                 var salary_leave = cells_v[69].replace(/^"(.*)"$/, '$1');
//                                 console.log(salary_leave);

//                                 cells_v = rows[i + 1].split(",");
//                                 var ot_days = cells_v[72].replace(/^"(.*)"$/, '$1');
//                                 console.log(ot_days);

//                                 cells_v = rows[i + 1].split(",");
//                                 var nfh_days = cells_v[75].replace(/^"(.*)"$/, '$1');
//                                 console.log(nfh_days);

//                                 cells_v = rows[i + 1].split(",");
//                                 var lop = cells_v[78].replace(/^"(.*)"$/, '$1');
//                                 console.log(lop);




//                                 // $.ajax({
//                                 //     url: "php/insert_payslip.php",
//                                 //     type: "get", //send it through get method
//                                 //     data: {
//                                 //         emp_name: emp_name,
//                                 //         fathername: fathername,
//                                 //         bank_acno: bank_acno,
//                                 //         bank: bank,
//                                 //         doj: doj,
//                                 //         dept: dept,
//                                 //         pfno: pfno,
//                                 //         dob: dob,
//                                 //         des: des,
//                                 //         esino: esino,
//                                 //         otamt: otamt,
//                                 //         grosspay: grosspay,
//                                 //         roundoff: roundoff,
//                                 //         total_dec: total_dec,
//                                 //         no_working_days: no_working_days,
//                                 //         total_leave: total_leave,
//                                 //         netpay: netpay,
//                                 //         attendance_days: attendance_days,
//                                 //         salary_leave: salary_leave,
//                                 //         ot_days: ot_days,
//                                 //         nfh_days: nfh_days,
//                                 //         lop: lop,
//                                 //         basic: basic,
//                                 //         pf: pf,
//                                 //         fda: fda,
//                                 //         ptax: ptax,
//                                 //         vda: vda,
//                                 //         esi: esi,
//                                 //         hra: hra,
//                                 //         otherallow: otherallow,
//                                 //         advance: advance,
//                                 //         sal_days: sal_days,
//                                 //         emp_id: emp_id,
//                                 //         pay_month: pay_month



//                                 //     },
//                                 //     success: function (response) {

//                                 //         uploadResponses.push(response.message);

//                                 //     },

//                                 //     error: function (xhr) {

//                                 //         uploadResponses.push(
//                                 //             (employee.emp_name || "Employee") +
//                                 //             " upload failed"
//                                 //         );

//                                 //     },

//                                 //     complete: function () {

//                                 //         completedUploads++;

//                                 //         // Show response only after all employees are processed
//                                 //         if (completedUploads === totalEmployees) {

//                                 //             let finalResponse = uploadResponses.join("\n");

//                                 //             salert("Upload Summary", finalResponse, "info");

//                                 //             console.log(finalResponse);

//                                 //         }

//                                 //     }
//                                 //     //   success: function (response) {
//                                 //     // console.log(response)





//                                 //     //   },
//                                 //     //   error: function (xhr) {
//                                 //     //       //Do Something to handle error
//                                 //     //   }
//                                 // });

//                                 // Capture employee name for this specific AJAX request
//                                 const uploadEmpName = emp_name;

//                                 $.ajax({
//                                     url: "php/insert_payslip.php",
//                                     type: "GET",

//                                     dataType: "json",

//                                     data: {
//                                         emp_name: emp_name,
//                                         fathername: fathername,
//                                         bank_acno: bank_acno,
//                                         bank: bank,
//                                         doj: doj,
//                                         dept: dept,
//                                         pfno: pfno,
//                                         dob: dob,
//                                         des: des,
//                                         esino: esino,
//                                         otamt: otamt,
//                                         grosspay: grosspay,
//                                         roundoff: roundoff,
//                                         total_dec: total_dec,
//                                         no_working_days: no_working_days,
//                                         total_leave: total_leave,
//                                         netpay: netpay,
//                                         attendance_days: attendance_days,
//                                         salary_leave: salary_leave,
//                                         ot_days: ot_days,
//                                         nfh_days: nfh_days,
//                                         lop: lop,
//                                         basic: basic,
//                                         pf: pf,
//                                         fda: fda,
//                                         ptax: ptax,
//                                         vda: vda,
//                                         esi: esi,
//                                         hra: hra,
//                                         otherallow: otherallow,
//                                         advance: advance,
//                                         sal_days: sal_days,
//                                         emp_id: emp_id,
//                                         pay_month: pay_month
//                                     },

//                                     success: function (response) {

//                                         if (response.status === "success") {

//                                             uploadResponses.push(
//                                                 response.emp_name + " uploaded successfully"
//                                             );

//                                         } else {

//                                             uploadResponses.push(
//                                                 uploadEmpName + " upload failed"
//                                             );

//                                         }

//                                     },

//                                     error: function (xhr) {

//                                         uploadResponses.push(
//                                             uploadEmpName + " upload failed"
//                                         );

//                                         console.error(xhr.responseText);

//                                     },


//                                     complete: function () {

//                                         completedUploads++;

//                                         console.log(
//                                             "Completed:",
//                                             completedUploads,
//                                             "/",
//                                             totalEmployees
//                                         );

//                                         // Update overlay progress
//                                         updateUploadProgress(
//                                             completedUploads,
//                                             totalEmployees
//                                         );

//                                         // All employees completed
//                                         if (completedUploads === totalEmployees) {

//                                             $("#uploadProgressText").text(
//                                                 "All payslips processed successfully!"
//                                             );

//                                             $("#uploadProgressFill").css("width", "100%");

//                                             $("#uploadProgressCount").text(
//                                                 "Completed: " + completedUploads + " / " + totalEmployees
//                                             );

//                                             setTimeout(function () {

//                                                 hideUploadOverlay();

//                                                 let finalResponse = uploadResponses.join("\n");

//                                                 let successCount = uploadResponses.filter(function (msg) {
//                                                     return msg.includes("uploaded successfully");
//                                                 }).length;

//                                                 let failedCount = totalEmployees - successCount;

//                                                 salert(
//                                                     "Payslip Upload Summary",
//                                                     finalResponse +
//                                                     "\n\nTotal Employees: " + totalEmployees +
//                                                     "\nSuccessful: " + successCount +
//                                                     "\nFailed: " + failedCount,
//                                                     failedCount === 0 ? "success" : "info"
//                                                 );

//                                             }, 1000);

//                                         }

//                                     }


//                                 });

//                             }
//                         }
//                     }
//                 }

//                 salert("Uploaded", "File uploaded Sucessfully for ." + pay_month, "success");
//             }
//             reader.readAsText(fileUpload.files[0]);

//         } else {
//             alert("This browser does not support HTML5.");
//         }
//     } else {
//         salert("Error", "Please upload a valid CSV file.", "error");

//     }

// }


async function Upload() {

    let uploadResponses = [];
    let completedUploads = 0;

    const fileUpload = document.getElementById("fileUpload");
    const fileName = fileUpload.value;

    const regex = /^([a-zA-Z0-9\s_\\.\-:])+(.csv|.txt)$/i;

    if (!regex.test(fileName)) {
        salert("Error", "Please upload a valid CSV file.", "error");
        return;
    }

    if (typeof FileReader === "undefined") {
        alert("This browser does not support HTML5.");
        return;
    }

    if (!fileUpload.files || fileUpload.files.length === 0) {
        salert("Error", "Please select a file.", "error");
        return;
    }

    const reader = new FileReader();

    reader.onload = async function (e) {

        const rows = e.target.result.split(/\r?\n/);

        let employees = [];

        // Extract CSV cell value safely
        function getValue(rowIndex, cellIndex) {

            if (!rows[rowIndex]) {
                return "";
            }

            let cells = rows[rowIndex].split(",");

            if (cells[cellIndex] === undefined) {
                return "";
            }

            return cells[cellIndex]
                .replace(/^"(.*)"$/, '$1')
                .trim();
        }

        // ==========================================
        // PREPARE EMPLOYEE PAYSLIP DATA
        // ==========================================

        for (let i = 0; i < rows.length; i++) {

            let cells = rows[i].split(",");

            if (cells.length <= 1) {
                continue;
            }

            // Find BASIC in any column
            let isBasicRow = cells.some(function (cell) {

                return cell.replace(/^"(.*)"$/, '$1').trim() === "BASIC";

            });

            if (!isBasicRow) {
                continue;
            }

            // Your existing employee object starts here
            let employee = {

                pay_month: getValue(i, 3),
                emp_name: getValue(i, 6),
                emp_id: getValue(i, 10),
                fathername: getValue(i, 13),
                bank: getValue(i, 16),
                bank_acno: getValue(i, 18),
                doj: getValue(i, 21),
                dept: getValue(i, 24),
                pfno: getValue(i, 27),
                dob: getValue(i, 30),
                des: getValue(i, 33),
                esino: getValue(i, 36),

                basic: getValue(i, 42),
                pf: getValue(i, 44),

                fda: getValue(i + 1, 42),
                ptax: getValue(i + 1, 44),

                vda: getValue(i + 2, 42),
                esi: getValue(i + 2, 44),

                hra: getValue(i + 3, 42),
                advance: getValue(i + 3, 44),

                otherallow: getValue(i + 4, 42),

                otamt: getValue(i, 46),
                grosspay: getValue(i, 48),
                roundoff: getValue(i, 50),
                total_dec: getValue(i, 52),

                no_working_days: getValue(i, 55),
                total_leave: getValue(i, 58),
                sal_days: getValue(i, 61),
                netpay: getValue(i, 63),

                attendance_days: getValue(i + 1, 66),
                salary_leave: getValue(i + 1, 69),
                ot_days: getValue(i + 1, 72),
                nfh_days: getValue(i + 1, 75),
                lop: getValue(i + 1, 78)

            };

            employees.push(employee);
        }

        // ==========================================
        // CHECK EMPLOYEES
        // ==========================================

        let totalEmployees = employees.length;

        if (totalEmployees === 0) {

            salert(
                "Error",
                "No employee payslip data found in the CSV file.",
                "error"
            );

            return;
        }

        console.log("Total Employees:", totalEmployees);

        // ==========================================
        // SHOW UPLOAD OVERLAY
        // ==========================================

        showUploadOverlay(totalEmployees);

        // ==========================================
        // SEQUENTIAL UPLOAD
        // ==========================================

        for (let i = 0; i < employees.length; i++) {

            let employee = employees[i];

            try {

                console.log(
                    "Uploading:",
                    employee.emp_name,
                    employee.emp_id
                );

                let response = await $.ajax({

                    url: "php/insert_payslip.php",

                    type: "GET",

                    dataType: "json",

                    timeout: 60000,

                    data: employee

                });

                if (response.status === "success") {

                    uploadResponses.push(
                        response.emp_name + " uploaded successfully"
                    );

                } else {

                    uploadResponses.push(
                        employee.emp_name + " upload failed"
                    );

                }

            } catch (error) {

                console.error(
                    "Upload failed for:",
                    employee.emp_name,
                    error
                );

                uploadResponses.push(
                    employee.emp_name + " upload failed"
                );

            }

            // ==========================================
            // UPDATE PROGRESS
            // ==========================================

            completedUploads++;

            console.log(
                "Completed:",
                completedUploads,
                "/",
                totalEmployees
            );

            updateUploadProgress(
                completedUploads,
                totalEmployees
            );

        }

        // ==========================================
        // FINAL UPLOAD SUMMARY
        // ==========================================

        let successCount = uploadResponses.filter(function (msg) {

            return msg.includes("uploaded successfully");

        }).length;

        let failedCount = totalEmployees - successCount;

        let finalResponse = uploadResponses.join("\n");

        $("#uploadProgressText").text(
            failedCount === 0
                ? "All payslips uploaded successfully!"
                : "Payslip upload completed with errors."
        );

        $("#uploadProgressFill").css("width", "100%");

        $("#uploadProgressCount").text(
            "Completed: " + completedUploads + " / " + totalEmployees
        );

        console.log(finalResponse);

        // Wait for the completion animation
        setTimeout(function () {

            hideUploadOverlay();

            let successList = uploadResponses.filter(function (msg) {
                return msg.includes("uploaded successfully");
            });

            let failedList = uploadResponses.filter(function (msg) {
                return msg.includes("Upload Failed") || msg.includes("upload failed");
            });

            let accordionHTML = `
                <div class="payslip-summary">

                    <!-- Summary Cards -->
                    <div class="summary-cards">

                        <div class="summary-card total-card">
                            <div class="summary-number">${totalEmployees}</div>
                            <div class="summary-label">Total Employees</div>
                        </div>

                        <div class="summary-card success-card">
                            <div class="summary-number">${successCount}</div>
                            <div class="summary-label">Successful</div>
                        </div>

                        <div class="summary-card failed-card">
                            <div class="summary-number">${failedCount}</div>
                            <div class="summary-label">Failed</div>
                        </div>

                    </div>

                    <!-- Accordion -->
                    <div class="accordion mt-3" id="payslipAccordion">

                        <!-- Success -->
                        <div class="accordion-item success-accordion">

                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#successEmployees">

                                    <span class="status-icon success-icon">✓</span>

                                    <span class="accordion-title">
                                        Successfully Uploaded
                                    </span>

                                    <span class="employee-count success-count">
                                        ${successList.length}
                                    </span>

                                </button>
                            </h2>

                            <div id="successEmployees"
                                class="accordion-collapse collapse"
                                data-bs-parent="#payslipAccordion">

                                <div class="accordion-body">

                                    <div class="employee-list success-list">
                                        ${successList.map(function (msg, index) {
                return `
                                                <div class="employee-row">
                                                    <span class="employee-index">${index + 1}</span>
                                                    <span class="employee-name">
                                                        ${msg.replace(" uploaded successfully", "")}
                                                    </span>
                                                    <span class="employee-status">✓</span>
                                                </div>
                                            `;
            }).join("")}
                                    </div>

                                </div>
                            </div>
                        </div>

                        <!-- Failed -->
                        <div class="accordion-item failed-accordion mt-2">

                            <h2 class="accordion-header">
                                <button class="accordion-button"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#failedEmployees">

                                    <span class="status-icon failed-icon">✕</span>

                                    <span class="accordion-title">
                                        Upload Failed
                                    </span>

                                    <span class="employee-count failed-count">
                                        ${failedList.length}
                                    </span>

                                </button>
                            </h2>

                            <div id="failedEmployees"
                                class="accordion-collapse collapse show"
                                data-bs-parent="#payslipAccordion">

                                <div class="accordion-body">

                                    <div class="employee-list failed-list">
                                        ${failedList.map(function (msg, index) {
                return `
                                                <div class="employee-row">
                                                    <span class="employee-index">${index + 1}</span>
                                                    <span class="employee-name">
                                                        ${msg.replace(/ upload failed.*/i, "")}
                                                    </span>
                                                    <span class="employee-status">✕</span>
                                                </div>
                                            `;
            }).join("")}
                                    </div>

                                </div>
                            </div>
                        </div>

                    </div>

                </div>
                `;

            Swal.fire({
                title: "Payslip Upload Summary",
                html: accordionHTML,
                width: "520px",
                confirmButtonText: "Done",
                confirmButtonColor: "#0d6efd",
                customClass: {
                    popup: "payslip-popup"
                }
            }).then((result) => {

                if (result.isConfirmed) {
                    location.reload();
                }

            });

        }, 1000);

    };

    reader.onerror = function () {

        salert(
            "Error",
            "Unable to read the CSV file.",
            "error"
        );

    };

    reader.readAsText(fileUpload.files[0]);

}


function salert(title, text, icon) {


    Swal.fire({
        title: title,
        text: text,
        icon: icon,
    });
}

// my code 

function showUploadOverlay(totalEmployees) {

    $("#uploadOverlay").css("display", "flex");

    $("#uploadProgressText").text("Uploading payslips...");

    $("#uploadProgressCount").text(
        "Completed: 0 / " + totalEmployees
    );

    $("#uploadProgressFill").css("width", "0%");
}

function updateUploadProgress(completedUploads, totalEmployees) {

    let percentage = totalEmployees > 0
        ? (completedUploads / totalEmployees) * 100
        : 0;

    $("#uploadProgressText").text(
        "Uploading payslips... Please wait"
    );

    $("#uploadProgressCount").text(
        "Completed: " + completedUploads + " / " + totalEmployees
    );

    $("#uploadProgressFill").css(
        "width",
        percentage + "%"
    );
}

function hideUploadOverlay() {

    $("#uploadOverlay").fadeOut(300);
}


