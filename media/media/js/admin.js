/**
 *
 * @param controlCheckbox
 */
function zasilkovnaCheckAll(controlCheckbox) {
	var className = 'js-' + jQuery(controlCheckbox).attr('id');
	var isChecked = jQuery(controlCheckbox).is(':checked');
	jQuery('input.' + className).each(function () {
		if (jQuery(this).prop('disabled')) return;
		jQuery(this).prop('checked', isChecked);
	});
}

/** Helper function for selectbox filter including reset of last task name.
 * This reset is required to prevent the previous action from being repeated.
 *
 * @param form reference to native HTML form object
 */
function resetTaskAndSubmitForm(form)
{
	jQuery('form[name=adminForm] input[type=hidden][name=task]').val('');
	form.submit();
}
