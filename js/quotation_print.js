$(document).ready(function () {

    const params = new URLSearchParams(window.location.search);

    const quotationId = params.get("quotation_id");



    if (!quotationId) {

        salert("Warning", "Quotation ID not found.", "warning");
        return;
    }


    loadQuotation(quotationId);

    $("#download_quotation_btn").on("click", function () {

        var quotation = $(this).val()
        waitForImages(function () {

            setTimeout(function () {

                downloadQuotation(quotation);

            }, 500);

        });
    })

});


function loadQuotation(quotationId) {

    $.ajax({

        url: "php/get_single_quotation.php",

        type: "post",

        data: {
            quotation_id: quotationId,
        },

        dataType: "json",

        success: function (response) {

            console.log("Quotation Response:", response);


            // ===============  SESSION EXPIRED ======================

            if (response.status === "error" && response.message === "Unauthorized") {

                window.location.href = "login.html";
                return;
            }


            // =============  ERROR ======================

            if (response.status !== "success") {

                salert("Error", response.message || "Unable to load quotation.", "error");
                return;
            }
            const quotation = response.quotation;

            const products = response.parts || [];

            // ============== QUOTATION ======================

            $("#quotationNo").text(
                quotation.quotation_no || ""
            );


            $("#quotationDate").text(
                formatDate(quotation.dated)
            );


            // ============== BILL TO ========================



            $("#billName").text(
                quotation.cus_name || ""
            );


            $("#billPhone").text(
                quotation.cus_phone || ""
            );


            $("#billAddress").text(
                quotation.cus_addr || ""
            );



            // ============= SHIP TO ========================



            $("#shipName").text(
                quotation.ship_to_name || ""
            );


            $("#shipPhone").text(
                quotation.ship_to_phone || ""
            );


            $("#shipAddress").text(
                quotation.ship_to_addr || ""
            );


            // =============== PRODUCTS ======================

            let productHtml = "";

            const minimumRows = 15;


            var count = 0;
            // Actual products
            products.forEach(function (product, index) {

                if (product.quotation_part_qty === 0) {
                    return;
                }

                count++;
                var amount = 0
                var value = product.quotation_part_price * product.quotation_part_qty;
                amount = value - (value * (product.quotation_part_discount || 0) / 100);
                productHtml += `

                    <tr>

                        <td class="text-center">
                            ${count}
                        </td>

                        <td class="product-name">
                            ${escapeHtml(product.quotation_part_name || "")}<br>
                            <span class='text-secondary small'>Part/No: ${escapeHtml(product.quotation_part_no || "")}</span>
                        </td>

                        <td class="text-center">
                            ${product.quotation_part_qty || ""}
                        </td>

                        <td class="text-center">
                            ${product.quotation_part_uom || ""}
                        </td>

                        <td class="text-center">
                            ${escapeHtml(product.quotation_part_hsn || "")}
                        </td>

                        <td class="text-right">
                            ${product.quotation_part_price
                        ? "₹" + formatMoney(product.quotation_part_price)
                        : ""}
                        </td>

                        <td class="text-center">
                            ${product.quotation_part_discount ? product.quotation_part_discount + "%" : "0%"}
                        </td>

                        <td class="text-center">
                            ${product.quotation_part_gst ? product.quotation_part_gst + "%" : 0 + "%"}
                        </td>

                        <td class="text-right">
                            ${amount
                        ? "₹" + formatMoney(amount)
                        : ""}
                        </td>

                    </tr>

                `;

            });


            // =============== ADD EMPTY ROWS ====================

            const emptyRows = Math.max(0, minimumRows - products.length);

            for (let i = 0; i < emptyRows; i++) {

                productHtml += `

                    <tr class="empty-product-row">

                        <td class="text-center">
                            ${count + i + 1}
                        </td>

                        <td class="product-name"></td>

                        <td class="text-center"></td>

                        <td class="text-center"></td>

                        <td class="product-hsn"></td>

                        <td class="text-right"></td>

                        <td class="text-center"></td>

                        <td class="text-center"></td>

                        <td class="text-right"></td>

                    </tr>

                `;

            }


            $("#quotationProducts").html(productHtml);


            // =========================================
            // TOTALS WITH GST BREAKDOWN
            // =========================================

            // Calculate subtotal
            let subTotal = 0;

            products.forEach(function (product) {

                const price = parseFloat(
                    product.price ?? product.quotation_part_price ?? 0
                );

                const qty = parseFloat(
                    product.qty ?? product.quotation_part_qty ?? 0
                );

                const discount = parseFloat(
                    product.discount ?? product.quotation_part_discount ?? 0
                );

                const amount = product.amount !== undefined
                    ? parseFloat(product.amount || 0)
                    : (price * qty) - ((price * qty) * discount / 100);

                subTotal += amount;

            });

            // Calculate GST
            const gstResult = calculateGST(products, quotation.state);

            // Grand total
            var grandTotal = Number(
                (subTotal + gstResult.totalGST).toFixed(2)
            );


            grandTotal = Math.round(grandTotal);
            // grandTotal = Math.ceil(grandTotal);  // Always rounds up
            // grandTotal = Math.floor(grandTotal); // Always rounds down

            // Display subtotal
            $("#subTotal").text(
                "₹" + formatMoney(subTotal)
            );

            // Display GST breakdown
            $("#gstTotal").html(gstResult.html);

            // Display grand total
            $("#grandTotal").text(
                "₹" + formatMoney(grandTotal)
            );

            // Amount in words
            $("#amountInWords").text(
                numberToWords(grandTotal)
            );


            // =========================================
            // AMOUNT IN WORDS
            // =========================================

            $("#amountInWords").text(
                numberToWords(
                    parseFloat(quotation.total_amount || 0)
                )
            );



        },


        error: function (xhr) {

            console.log(xhr.responseText);

            salert("Error", "Unable to load quotation. Please try again.", "error");

        }

    });

}

// =====================================================
// GST CALCULATION FUNCTION
// =====================================================
function calculateGST(products, state) {

    const gstGroups = {};

    products.forEach(function (product) {

        if (product.quotation_part_qty === 0) {
            return;
        }

        const gstRate = parseFloat(
            product.gst ?? product.quotation_part_gst ?? 0
        );

        const qty = parseFloat(
            product.qty ?? product.quotation_part_qty ?? 0
        );

        const price = parseFloat(
            product.price ?? product.quotation_part_price ?? 0
        );

        const discount = parseFloat(
            product.discount ?? product.quotation_part_discount ?? 0
        );

        // Taxable amount after discount
        const taxableAmount = (price * qty) - ((price * qty) * discount / 100);

        if (!gstGroups[gstRate]) {
            gstGroups[gstRate] = {
                taxableAmount: 0,
                gstAmount: 0
            };
        }

        const gstAmount = taxableAmount * gstRate / 100;

        gstGroups[gstRate].taxableAmount += taxableAmount;
        gstGroups[gstRate].gstAmount += gstAmount;

    });

    let gstHtml = "";
    let totalGST = 0;

    Object.keys(gstGroups)
        .sort((a, b) => Number(a) - Number(b))
        .forEach(function (rate) {

            const gstAmount = Number(
                gstGroups[rate].gstAmount.toFixed(2)
            );

            const halfGST = Number((gstAmount / 2).toFixed(2));

            totalGST += gstAmount;

            if (state === "outside") {

                gstHtml += `
                    <div>
                        IGST ${rate}% :
                        ₹${formatMoney(gstAmount)}
                    </div>
                `;

            } else {

                gstHtml += `
                    <div>
                        SGST ${Number(rate) / 2}% :
                        ₹${formatMoney(halfGST)}
                    </div>

                    <div>
                        CGST ${Number(rate) / 2}% :
                        ₹${formatMoney(halfGST)}
                    </div>
                `;

            }

        });

    return {
        html: gstHtml,
        totalGST: Number(totalGST.toFixed(2))
    };

}

// =====================================================
// DOWNLOAD PDF
// =====================================================

function downloadQuotation(quotationNo) {

    const element = document.querySelector(".quotation");


    const safeQuotationNo =
        (quotationNo || "quotation")
            .replace(/[\/\\:*?"<>|]/g, "-");


    const options = {

        margin: [8, 8, 10, 8],

        filename:
            safeQuotationNo + ".pdf",

        image: {
            type: "jpeg",
            quality: 0.98
        },

        html2canvas: {

            scale: 2,

            useCORS: true,

            allowTaint: false

        },

        jsPDF: {

            unit: "mm",

            format: "a4",

            orientation: "portrait"

        },

        pagebreak: {

            mode: [
                "css",
                "legacy"
            ]

        }

    };


    html2pdf()

        .set(options)

        .from(element)

        .save();

}


// =====================================================
// FORMAT MONEY
// =====================================================

function formatMoney(value) {

    const number = parseFloat(value || 0);

    return number.toLocaleString(
        "en-IN",
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

}


// =====================================================
// FORMAT DATE
// =====================================================

function formatDate(dateString) {

    if (!dateString) {
        return "";
    }


    const date = new Date(
        dateString.replace(" ", "T")
    );


    if (isNaN(date.getTime())) {

        return dateString;

    }


    const day =
        String(date.getDate()).padStart(2, "0");

    const month =
        String(date.getMonth() + 1).padStart(2, "0");

    const year =
        date.getFullYear();


    return `${day}-${month}-${year}`;

}


// =====================================================
// TERMS FORMAT
// =====================================================

function formatTerms(terms) {

    if (!terms) {
        return "";
    }

    if (typeof terms === "string") {

        terms = terms.trim();

        if (!terms) {
            return "";
        }

        try {

            terms = JSON.parse(terms);

        } catch (e) {

        }

    }


    if (Array.isArray(terms)) {

        let html = "<ol>";

        terms.forEach(function (item) {

            let text = "";

            if (
                typeof item === "object" &&
                item !== null
            ) {

                text = item.term || "";

            }

            else {

                text = item || "";

            }


            text = String(text).trim();


            if (text !== "") {

                html += `
                    <li>
                        ${escapeHtml(text)}
                    </li>
                `;

            }

        });


        html += "</ol>";

        return html;
    }


    if (
        typeof terms === "string" &&
        terms.includes("<") &&
        terms.includes(">")
    ) {

        return terms;

    }


    if (typeof terms === "string") {

        const lines = terms
            .split(/\r?\n/)
            .map(line => line.trim())
            .filter(line => line !== "");


        if (lines.length === 0) {

            return "";

        }


        let html = "<ol>";


        lines.forEach(function (line) {

            html += `
                <li>
                    ${escapeHtml(line)}
                </li>
            `;

        });


        html += "</ol>";

        return html;
    }


    return "";
}


// =====================================================
// WAIT FOR IMAGES
// =====================================================

function waitForImages(callback) {

    const images =
        document.images;


    let loaded = 0;


    if (images.length === 0) {

        callback();

        return;

    }


    function imageLoaded() {

        loaded++;


        if (loaded >= images.length) {

            callback();

        }

    }


    for (let i = 0; i < images.length; i++) {

        if (images[i].complete) {

            imageLoaded();

        } else {

            images[i].addEventListener(
                "load",
                imageLoaded
            );

            images[i].addEventListener(
                "error",
                imageLoaded
            );

        }

    }

}


// =====================================================
// ESCAPE HTML
// =====================================================

function escapeHtml(value) {

    return String(value || "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

}


// =====================================================
// NUMBER TO WORDS - INDIAN FORMAT
// =====================================================

function numberToWords(number) {

    number = Math.round(
        Number(number || 0)
    );


    if (number === 0) {

        return "Rupees Zero Only.";

    }


    const ones = [

        "",
        "One",
        "Two",
        "Three",
        "Four",
        "Five",
        "Six",
        "Seven",
        "Eight",
        "Nine",
        "Ten",
        "Eleven",
        "Twelve",
        "Thirteen",
        "Fourteen",
        "Fifteen",
        "Sixteen",
        "Seventeen",
        "Eighteen",
        "Nineteen"

    ];


    const tens = [

        "",
        "",
        "Twenty",
        "Thirty",
        "Forty",
        "Fifty",
        "Sixty",
        "Seventy",
        "Eighty",
        "Ninety"

    ];


    function convertLessThan100(n) {

        if (n < 20) {

            return ones[n];

        }


        return (
            tens[Math.floor(n / 10)] +
            (n % 10
                ? " " + ones[n % 10]
                : "")
        );

    }


    function convertLessThan1000(n) {

        if (n < 100) {

            return convertLessThan100(n);

        }


        return (
            ones[Math.floor(n / 100)] +
            " Hundred" +
            (n % 100
                ? " " + convertLessThan100(n % 100)
                : "")
        );

    }


    let result = "";


    const crore =
        Math.floor(number / 10000000);

    number %= 10000000;


    const lakh =
        Math.floor(number / 100000);

    number %= 100000;


    const thousand =
        Math.floor(number / 1000);

    number %= 1000;


    const hundred = number;


    if (crore) {

        result +=
            convertLessThan100(crore) +
            " Crore ";

    }


    if (lakh) {

        result +=
            convertLessThan100(lakh) +
            " Lakh ";

    }


    if (thousand) {

        result +=
            convertLessThan100(thousand) +
            " Thousand ";

    }


    if (hundred) {

        result +=
            convertLessThan1000(hundred);

    }


    return (
        "Rupees " +
        result.trim() +
        " Only."
    );

}


function salert(title, text, icon) {

    Swal.fire({
        title: title,
        text: text,
        icon: icon
    });

}
