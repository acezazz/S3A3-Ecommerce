$.get(
    "./php/getOrders.php",
    function(response, status){
        if(status === "success" && response !== "false") {
            $("#orderTableBody").html(response);
        }
    }
);

$("#createReportSelect").on("change", function(event) {
    $("#reportDownload").css("display", "none");

    if($(this).val() !== "") {
        $("#createReportExport").attr("disabled", false);
    } else {
        $("#createReportExport").attr("disabled", true);
    }
});

$("#createReportForm").on("submit", function(event) {
    event.preventDefault();

    $.post(
        "./php/createReport.php",
        {
            fileType: $("#createReportSelect").val()
        },
        function(response, status){
            if(status === "success" && response !== "false") {
                $("#reportDownload").css("display", "inline-block");
                $("#reportDownload").attr("href", response);
            }
        }
    );
});

$("#createReport").on('hidden.bs.modal', function(event) {
    $("#createReportForm").trigger("reset");
    $("#createReportExport").attr("disabled", true);
    $("#reportDownload").css("display", "none");
});