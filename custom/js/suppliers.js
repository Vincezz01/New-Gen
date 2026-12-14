var manageSuppliersTable;

$(document).ready(function() {
	// top nav bar
	$('#navSuppliers').addClass('active');

	// manage suppliers data table
	manageSuppliersTable = $('#manageSuppliersTable').DataTable({
		'ajax': 'php_action/fetchSuppliers.php',
		'order': []
	});

	// add supplier modal btn clicked
	$("#addSupplierModalBtn").unbind('click').bind('click', function() {
		// supplier form reset
		$("#submitSupplierForm")[0].reset();

		// remove text-error
		$(".text-danger").remove();
		// remove form-group error
		$(".form-group").removeClass('has-error').removeClass('has-success');

		// submit supplier form
		$("#submitSupplierForm").unbind('submit').bind('submit', function() {
			// form validation
			var supplierName = $("#supplierName").val().trim();
			var contactPerson = $("#contactPerson").val().trim();
			var phone = $("#phone").val().trim();
			var email = $("#email").val().trim();
			var address = $("#address").val().trim();
			var supplierStatus = $("#supplierStatus").val();

			if (supplierName == "") {
				$("#supplierName").after('<p class="text-danger">Supplier Name field is required</p>');
				$('#supplierName').closest('.form-group').addClass('has-error');
			} else {
				$("#supplierName").closest('.form-group').find('.text-danger').remove();
				$('#supplierName').closest('.form-group').removeClass('has-error').addClass('has-success');
			}

			if (contactPerson == "") {
				$("#contactPerson").after('<p class="text-danger">Contact Person field is required</p>');
				$('#contactPerson').closest('.form-group').addClass('has-error');
			} else {
				$("#contactPerson").closest('.form-group').find('.text-danger').remove();
				$('#contactPerson').closest('.form-group').removeClass('has-error').addClass('has-success');
			}

			if (phone == "") {
				$("#phone").after('<p class="text-danger">Phone field is required</p>');
				$('#phone').closest('.form-group').addClass('has-error');
			} else {
				$("#phone").closest('.form-group').find('.text-danger').remove();
				$('#phone').closest('.form-group').removeClass('has-error').addClass('has-success');
			}

			if (email == "") {
				$("#email").after('<p class="text-danger">Email field is required</p>');
				$('#email').closest('.form-group').addClass('has-error');
			} else {
				$("#email").closest('.form-group').find('.text-danger').remove();
				$('#email').closest('.form-group').removeClass('has-error').addClass('has-success');
			}

			if (address == "") {
				$("#address").after('<p class="text-danger">Address field is required</p>');
				$('#address').closest('.form-group').addClass('has-error');
			} else {
				$("#address").closest('.form-group').find('.text-danger').remove();
				$('#address').closest('.form-group').removeClass('has-error').addClass('has-success');
			}

			if (supplierStatus == "") {
				$("#supplierStatus").after('<p class="text-danger">Status field is required</p>');
				$('#supplierStatus').closest('.form-group').addClass('has-error');
			} else {
				$("#supplierStatus").closest('.form-group').find('.text-danger').remove();
				$('#supplierStatus').closest('.form-group').removeClass('has-error').addClass('has-success');
			}

			if (supplierName && contactPerson && phone && email && address && supplierStatus) {
				// submit loading button
				$("#createSupplierBtn").button('loading');

				var form = $(this);

				$.ajax({
					url: form.attr('action'),
					type: form.attr('method'),
					data: form.serialize(),
					dataType: 'json',
					success: function(response) {
						// submit loading button
						$("#createSupplierBtn").button('reset');

						if (response.success == true) {
							$("#submitSupplierForm")[0].reset();

							$("html, body, div.modal, div.modal-content, div.modal-body").animate({ scrollTop: '0' }, 100);

							// shows a successful message after operation
							$('#add-supplier-messages').html('<div class="alert alert-success">' +
								'<button type="button" class="close" data-dismiss="alert">&times;</button>' +
								'<strong><i class="glyphicon glyphicon-ok-sign"></i></strong> ' + response.messages +
								'</div>');

							// remove the messages
							$(".alert-success").delay(500).show(10, function() {
								$(this).delay(3000).hide(10, function() {
									$(this).remove();
								});
							});

							// reload the manage suppliers table
							manageSuppliersTable.ajax.reload(null, true);

							// remove text-error
							$(".text-danger").remove();
							// remove form-group error
							$(".form-group").removeClass('has-error').removeClass('has-success');
						}
					}
				});
			}

			return false;
		}); // /submit supplier form
	}); // /add supplier modal btn clicked
}); // /document.ready

function editSupplier(supplierId = null) {
	if (supplierId) {
		$("#supplierId").remove();
		// remove text-error
		$(".text-danger").remove();
		// remove form-group error
		$(".form-group").removeClass('has-error').removeClass('has-success');
		// modal spinner
		$('.div-loading').removeClass('div-hide');
		// modal div
		$('.div-result').addClass('div-hide');

		$.ajax({
			url: 'php_action/fetchSelectedSupplier.php',
			type: 'post',
			data: { supplierId: supplierId },
			dataType: 'json',
			success: function(response) {
				// modal spinner
				$('.div-loading').addClass('div-hide');
				// modal div
				$('.div-result').removeClass('div-hide');

				// supplier id hidden input
				$(".editSupplierFooter").append('<input type="hidden" name="supplierId" id="supplierId" value="' + response.supplier_id + '" />');

				// populate fields
				$("#editSupplierName").val(response.supplier_name);
				$("#editContactPerson").val(response.contact_person);
				$("#editPhone").val(response.phone);
				$("#editEmail").val(response.email);
				$("#editAddress").val(response.address);
				$("#editSupplierStatus").val(response.status);

				// update the supplier data function
				$("#editSupplierForm").unbind('submit').bind('submit', function() {
					var supplierName = $("#editSupplierName").val().trim();
					var contactPerson = $("#editContactPerson").val().trim();
					var phone = $("#editPhone").val().trim();
					var email = $("#editEmail").val().trim();
					var address = $("#editAddress").val().trim();
					var supplierStatus = $("#editSupplierStatus").val();

					if (supplierName == "") {
						$("#editSupplierName").after('<p class="text-danger">Supplier Name field is required</p>');
						$('#editSupplierName').closest('.form-group').addClass('has-error');
					} else {
						$("#editSupplierName").closest('.form-group').find('.text-danger').remove();
						$('#editSupplierName').closest('.form-group').removeClass('has-error').addClass('has-success');
					}

					if (contactPerson == "") {
						$("#editContactPerson").after('<p class="text-danger">Contact Person field is required</p>');
						$('#editContactPerson').closest('.form-group').addClass('has-error');
					} else {
						$("#editContactPerson").closest('.form-group').find('.text-danger').remove();
						$('#editContactPerson').closest('.form-group').removeClass('has-error').addClass('has-success');
					}

					if (phone == "") {
						$("#editPhone").after('<p class="text-danger">Phone field is required</p>');
						$('#editPhone').closest('.form-group').addClass('has-error');
					} else {
						$("#editPhone").closest('.form-group').find('.text-danger').remove();
						$('#editPhone').closest('.form-group').removeClass('has-error').addClass('has-success');
					}

					if (email == "") {
						$("#editEmail").after('<p class="text-danger">Email field is required</p>');
						$('#editEmail').closest('.form-group').addClass('has-error');
					} else {
						$("#editEmail").closest('.form-group').find('.text-danger').remove();
						$('#editEmail').closest('.form-group').removeClass('has-error').addClass('has-success');
					}

					if (address == "") {
						$("#editAddress").after('<p class="text-danger">Address field is required</p>');
						$('#editAddress').closest('.form-group').addClass('has-error');
					} else {
						$("#editAddress").closest('.form-group').find('.text-danger').remove();
						$('#editAddress').closest('.form-group').removeClass('has-error').addClass('has-success');
					}

					if (supplierStatus == "") {
						$("#editSupplierStatus").after('<p class="text-danger">Status field is required</p>');
						$('#editSupplierStatus').closest('.form-group').addClass('has-error');
					} else {
						$("#editSupplierStatus").closest('.form-group').find('.text-danger').remove();
						$('#editSupplierStatus').closest('.form-group').removeClass('has-error').addClass('has-success');
					}

					if (supplierName && contactPerson && phone && email && address && supplierStatus) {
						// submit loading button
						$("#editSupplierBtn").button('loading');

						var form = $(this);

						$.ajax({
							url: form.attr('action'),
							type: form.attr('method'),
							data: form.serialize(),
							dataType: 'json',
							success: function(response) {
								// submit loading button
								$("#editSupplierBtn").button('reset');

								if (response.success == true) {
									$("html, body, div.modal, div.modal-content, div.modal-body").animate({ scrollTop: '0' }, 100);

									// shows a successful message after operation
									$('#edit-supplier-messages').html('<div class="alert alert-success">' +
										'<button type="button" class="close" data-dismiss="alert">&times;</button>' +
										'<strong><i class="glyphicon glyphicon-ok-sign"></i></strong> ' + response.messages +
										'</div>');

									// remove the messages
									$(".alert-success").delay(500).show(10, function() {
										$(this).delay(3000).hide(10, function() {
											$(this).remove();
										});
									});

									// reload the manage suppliers table
									manageSuppliersTable.ajax.reload(null, true);

									// remove text-error
									$(".text-danger").remove();
									// remove form-group error
									$(".form-group").removeClass('has-error').removeClass('has-success');
								}
							}
						});
					}

					return false;
				}); // /update supplier data function
			}
		}); // /ajax fetchSelectedSupplier
	} else {
		alert('Error: please refresh the page');
	}
} // /editSupplier

// remove supplier
function removeSupplier(supplierId = null) {
	if (supplierId) {
		$("#removeSupplierBtn").unbind('click').bind('click', function() {
			// loading remove button
			$("#removeSupplierBtn").button('loading');

			$.ajax({
				url: 'php_action/removeSupplier.php',
				type: 'post',
				data: { supplierId: supplierId },
				dataType: 'json',
				success: function(response) {
					// loading remove button
					$("#removeSupplierBtn").button('reset');

					if (response.success == true) {
						// hide remove supplier modal
						$("#removeSupplierModal").modal('hide');

						// reload the suppliers table
						manageSuppliersTable.ajax.reload(null, false);

						// show success message
						$(".remove-messages").html('<div class="alert alert-success">' +
							'<button type="button" class="close" data-dismiss="alert">&times;</button>' +
							'<strong><i class="glyphicon glyphicon-ok-sign"></i></strong> ' + response.messages +
							'</div>');

						$(".alert-success").delay(500).show(10, function() {
							$(this).delay(3000).hide(10, function() {
								$(this).remove();
							});
						});
					} else {
						$(".removeSupplierMessages").html('<div class="alert alert-danger">' +
							'<button type="button" class="close" data-dismiss="alert">&times;</button>' +
							'<strong><i class="glyphicon glyphicon-exclamation-sign"></i></strong> ' + response.messages +
							'</div>');

						$(".alert-danger").delay(500).show(10, function() {
							$(this).delay(3000).hide(10, function() {
								$(this).remove();
							});
						});
					}
				}
			}); // /ajax removeSupplier
			return false;
		}); // /removeSupplierBtn clicked
	} // /if supplierId
} // /removeSupplier