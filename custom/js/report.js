$(document).ready(function () {
	var currentReportTitle = 'Solar Grid CRM Report';
	var currentReportRequest = null;

	function formatPeso(val) {
		return '₱' + Number(val || 0).toLocaleString('en-PH', {
			minimumFractionDigits: 2,
			maximumFractionDigits: 2
		});
	}

	function toIsoDate(d) {
		return d.getFullYear() + '-' +
			String(d.getMonth() + 1).padStart(2, '0') + '-' +
			String(d.getDate()).padStart(2, '0');
	}

	function syncActiveKpiCard(type) {
		$('.js-kpi-report').removeClass('active');
		$('.js-kpi-report[data-report="' + type + '"]').addClass('active');
	}

	function toggleProductFilter() {
		if ($('#reportType').val() === 'stocks') {
			$('#productFilterWrap').show();
		} else {
			$('#productFilterWrap').hide();
		}
	}

	// Clicking any of the 5 KPI cards switches & auto-generates that report
	$('.js-kpi-report').on('click', function () {
		var reportType = $(this).data('report');
		$('#reportType').val(reportType);
		syncActiveKpiCard(reportType);
		toggleProductFilter();
		loadReport();
	});

	$('#reportType').on('change', function () {
		var reportType = $(this).val();
		syncActiveKpiCard(reportType);
		toggleProductFilter();
		loadReport();
	});

	$('#productId, #groupBy').on('change', function () {
		loadReport();
	});

	// Quick period buttons: Weekly, Monthly, Quarterly, Yearly
	$('.js-period-preset').on('click', function () {
		var period = $(this).data('period');
		$('.js-period-preset').removeClass('active');
		$(this).addClass('active');

		var now = new Date();
		var s, e;
		if (period === 'weekly') {
			s = new Date(now.getFullYear(), now.getMonth(), now.getDate() - now.getDay());
			e = new Date(s.getFullYear(), s.getMonth(), s.getDate() + 6);
		} else if (period === 'quarterly') {
			var qStart = Math.floor(now.getMonth() / 3) * 3;
			s = new Date(now.getFullYear(), qStart, 1);
			e = new Date(now.getFullYear(), qStart + 3, 0);
		} else if (period === 'yearly') {
			s = new Date(now.getFullYear(), 0, 1);
			e = new Date(now.getFullYear(), 11, 31);
		} else {
			s = new Date(now.getFullYear(), now.getMonth(), 1);
			e = new Date(now.getFullYear(), now.getMonth() + 1, 0);
		}

		$('#startDate').val(toIsoDate(s));
		$('#endDate').val(toIsoDate(e));
		loadReport();
	});

	// Auto-generate when Start Date or End Date changes
	$('#startDate, #endDate').on('change', function () {
		$('.js-period-preset').removeClass('active');
		if ($('#startDate').val() && $('#endDate').val()) {
			loadReport();
		}
	});

	function loadReport() {
		var startDate = $('#startDate').val();
		var endDate   = $('#endDate').val();

		if (!startDate || !endDate) {
			return;
		}

		if (currentReportRequest && currentReportRequest.readyState !== 4) {
			currentReportRequest.abort();
		}

		$('#reportMetaStatus').html('<i class="fa fa-spinner fa-spin"></i> Generating report...');

		currentReportRequest = $.ajax({
			url: 'php_action/generateReport.php',
			type: 'POST',
			data: $('#systemReportForm').serialize(),
			dataType: 'json',
			success: function (res) {
				if (res && res.success) {
					currentReportTitle = res.title || 'Solar Grid CRM Report';
					$('#reportOutputContainer').html(res.html);
					$('#reportMetaStatus').html(
						'<strong>' + $('<div>').text(currentReportTitle).html() + '</strong> &mdash; ' +
						$('<div>').text(res.period || '').html()
					);

					if (res.kpis) {
						$('#kpiStocks').text(Number(res.kpis.totalStocks || 0).toLocaleString('en-PH'));
						$('#kpiStocksSub').text(
							res.kpis.outOfStockCount > 0
								? res.kpis.outOfStockCount + ' out-of-stock item(s)'
								: 'Active inventory units'
						);
						$('#kpiClients').text(Number(res.kpis.totalClients || 0).toLocaleString('en-PH'));
						$('#kpiRevenue').text(formatPeso(res.kpis.totalRevenue));
						$('#kpiExpenses').text(formatPeso(res.kpis.totalExpenses));
						$('#kpiPending').text(Number(res.kpis.pendingInstall || 0).toLocaleString('en-PH'));
						$('#kpiNetSub').text('Net Profit: ' + formatPeso(res.kpis.netProfit));
					}
				} else {
					$('#reportOutputContainer').html('<div class="alert alert-danger">Failed to generate report.</div>');
				}
			},
			error: function (xhr, status) {
				if (status === 'abort') return;
				$('#reportMetaStatus').text('Error loading report.');
				$('#reportOutputContainer').html('<div class="alert alert-danger">Could not fetch report data. Please try again.</div>');
			}
		});
	}

	$('#systemReportForm').on('submit', function (e) {
		e.preventDefault();
		loadReport();
	});

	function buildPrintableDocument(title, bodyHtml) {
		return '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' + title + '</title>' +
			'<style>' +
			'body{font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#111;margin:20px;}' +
			'h3{margin:0 0 4px 0;font-size:18px;} h4{margin:14px 0 6px 0;font-size:14px;}' +
			'p{margin:0 0 12px 0;color:#444;}' +
			'table{width:100%;border-collapse:collapse;margin-bottom:16px;}' +
			'th,td{border:1px solid #cbd5e1;padding:6px 8px;text-align:left;}' +
			'th{background:#f1f5f9;font-weight:bold;}' +
			'.text-right{text-align:right;} .text-center{text-align:center;}' +
			'.text-success{color:#15803d;} .text-danger{color:#be123c;}' +
			'.label{display:inline-block;padding:2px 6px;border-radius:3px;font-size:10px;font-weight:bold;color:#fff;}' +
			'.label-success{background:#16a34a;} .label-warning{background:#d97706;} .label-danger{background:#dc2626;}' +
			'.active th,.active td{background:#e2e8f0;font-weight:bold;}' +
			'@media print{@page{size:landscape;margin:12mm;}}' +
			'</style></head><body>' +
			'<div style="margin-bottom:10px;font-size:11px;color:#64748b;">SOLAR GRID CRM &mdash; Generated ' + new Date().toLocaleString() + '</div>' +
			bodyHtml +
			'</body></html>';
	}

	function slugFileName(ext) {
		var type = $('#reportType').val() || 'report';
		var s = $('#startDate').val() || '';
		var e = $('#endDate').val() || '';
		return 'solar-crm-' + type + '-' + s + '_to_' + e + '.' + ext;
	}

	// Print
	$('#printReportBtn').on('click', function () {
		var content = $('#reportOutputContainer').html();
		var win = window.open('', 'SolarCRMReportPrint', 'height=700,width=1000');
		win.document.write(buildPrintableDocument(currentReportTitle, content));
		win.document.close();
		win.focus();
		setTimeout(function () { win.print(); }, 250);
	});

	// Export PDF
	$('#exportPdfBtn').on('click', function () {
		var content = $('#reportOutputContainer').html();
		var win = window.open('', 'SolarCRMReportPDF', 'height=700,width=1000');
		win.document.write(buildPrintableDocument(currentReportTitle, content));
		win.document.close();
		win.focus();
		setTimeout(function () { win.print(); }, 250);
	});

	// Export Word (.doc)
	$('#exportWordBtn').on('click', function () {
		var content = $('#reportOutputContainer').html();
		var docHtml = '<html xmlns:o="urn:schemas-microsoft-com:office:office" ' +
			'xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">' +
			'<head><meta charset="utf-8"><title>' + currentReportTitle + '</title>' +
			'<style>body{font-family:Calibri,Arial,sans-serif;font-size:11pt;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #999;padding:5px;}th{background:#eee;}.text-right{text-align:right;}</style>' +
			'</head><body>' + content + '</body></html>';
		var blob = new Blob(['\ufeff', docHtml], { type: 'application/msword' });
		var url = URL.createObjectURL(blob);
		var a = document.createElement('a');
		a.href = url;
		a.download = slugFileName('doc');
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
		URL.revokeObjectURL(url);
	});

	// Export Excel (.xls)
	$('#exportExcelBtn').on('click', function () {
		var content = $('#reportOutputContainer').html();
		var xlsHtml = '<html xmlns:o="urn:schemas-microsoft-com:office:office" ' +
			'xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">' +
			'<head><meta charset="utf-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>' +
			'<x:Name>Report</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet>' +
			'</x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->' +
			'<style>table{border-collapse:collapse;}th,td{border:1px solid #999;padding:4px;}th{background:#e2e8f0;font-weight:bold;}</style>' +
			'</head><body>' + content + '</body></html>';
		var blob = new Blob(['\ufeff', xlsHtml], { type: 'application/vnd.ms-excel;charset=utf-8;' });
		var url = URL.createObjectURL(blob);
		var a = document.createElement('a');
		a.href = url;
		a.download = slugFileName('xls');
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
		URL.revokeObjectURL(url);
	});

	// Initial load
	syncActiveKpiCard($('#reportType').val());
	toggleProductFilter();
	loadReport();
});