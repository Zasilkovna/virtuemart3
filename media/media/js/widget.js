var packetaRadioSelector = 'input[type="radio"][name="virtuemart_shipmentmethod_id"][data-is-packeta="1"]';

function getSelectedPacketeryBox() {
	return jQuery(packetaRadioSelector + ':checked').closest('.zasilkovna_box');
}

function isPacketeryShippingSelected() {
	var zasilkovnaBox = getSelectedPacketeryBox();
	return zasilkovnaBox.length === 1;
}

function isPacketeryShippingPointSelected() {
	var selectedPoint = getSelectedPacketeryBox().find('.picked-delivery-place');
	return !!selectedPoint.text();
}

jQuery(function($) {
	var boxSelector = '.zasilkovna_box';
	var shipmentSelector = 'input[name="virtuemart_shipmentmethod_id"]';
	var observedBoxes = new Set();

	function updateBox(box) {
		var radio = box.querySelector(packetaRadioSelector);
		$(box).find('.zas-box').toggle(!!radio && radio.checked);
	}

	// Watch the outer box, since the picker itself starts hidden.
	var visibilityObserver = typeof IntersectionObserver === 'function'
		? new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (entry.isIntersecting) {
					updateBox(entry.target);
				}
			});
		})
		: null;

	var opcValidationRegistered = false;

	function refreshBoxes() {
		observedBoxes.forEach(function(box) {
			if (!document.body.contains(box)) {
				if (visibilityObserver) {
					visibilityObserver.unobserve(box);
				}
				observedBoxes.delete(box);
			}
		});

		document.querySelectorAll(boxSelector).forEach(function(box) {
			if (!observedBoxes.has(box)) {
				observedBoxes.add(box);
				if (visibilityObserver) {
					visibilityObserver.observe(box);
				}
			}
			updateBox(box);
		});

		if (!opcValidationRegistered && typeof window.addOpcTriggerer === 'function') {
			window.packetery = window.packetery || {};
			window.packetery.opcValidationCallback = function() {
				var options = $(packetaRadioSelector + ':checked').data('packetaOptions');
				if (options && options.opcPickupPointRequired !== undefined
					&& isPacketeryShippingSelected() && !isPacketeryShippingPointSelected()) {
					alert(options.opcPickupPointRequired);
					return false;
				}
				return true;
			};
			window.addOpcTriggerer('callSubmitFunct', 'window.packetery.opcValidationCallback');
			opcValidationRegistered = true;
		}
	}

	refreshBoxes();

	// Ajax can replace the shipment list before any of its boxes are visible.
	if (typeof MutationObserver === 'function') {
		var observedSelector = boxSelector + ', ' + shipmentSelector;
		var shipmentObserver = new MutationObserver(function(records) {
			var shipmentsChanged = records.some(function(record) {
				if (record.type === 'attributes') {
					return record.target.matches(shipmentSelector);
				}
				return Array.prototype.some.call(record.addedNodes, containsShipment)
					|| Array.prototype.some.call(record.removedNodes, containsShipment);
			});
			if (shipmentsChanged) {
				refreshBoxes();
			}
		});

		function containsShipment(node) {
			return node.nodeType === 1 && (node.matches(observedSelector) || node.querySelector(observedSelector));
		}

		shipmentObserver.observe(document.body, {
			childList: true,
			subtree: true,
			attributes: true,
			attributeFilter: ['checked']
		});
	}

	$(document).on('change.packeteryShipping', shipmentSelector, refreshBoxes);
	window.addEventListener('load', refreshBoxes);

	jQuery('body').off('click.packeteryOpenWidget').on('click.packeteryOpenWidget', '.zasilkovna_box .open-packeta-widget', function () {
		var $box = jQuery(this).closest(boxSelector);
		var $radio = $box.find(packetaRadioSelector + ':checked');
		var options = $radio.data('packetaOptions');
		if (!options || typeof options !== 'object') {
			return;
		}

		var widgetOptions = {
			appIdentity: options.version,
			language: options.language
		};

		if (options.vendors && options.vendors.length > 0) {
			widgetOptions.vendors = options.vendors;
		}

		Packeta.Widget.pick(options.apiKey, function(pickupPoint){
			if (pickupPoint === null)
				return;
			if (!pickupPoint.id)
				return;

			var selectedShipmentId = $radio.val();
			$(packetaRadioSelector).filter(function() {
				return this.value === selectedShipmentId;
			}).closest(boxSelector).find('.picked-delivery-place').text(pickupPoint.nameStreet + ', ' + pickupPoint.zip);

			Virtuemart.startVmLoading({data: {msg: ''}});
			jQuery.ajax({
				type: "POST",
				url: options.savePickupPointUrl,
				data: {
					branch_id: pickupPoint.id,
					branch_name_street: pickupPoint.nameStreet + ", " + pickupPoint.zip,
					branch_country: pickupPoint.country,
					branch_carrier_id: pickupPoint.carrierId ? pickupPoint.carrierId : '',
					branch_carrier_pickup_point: pickupPoint.carrierPickupPointId ? pickupPoint.carrierPickupPointId : '',
					shipment_id: selectedShipmentId,
				},
				complete: function() {
					Virtuemart.stopVmLoading();
				},
			});

		}, widgetOptions);
	});
});
