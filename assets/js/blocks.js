/**
 * PlaceBridge block editor UI. Plain ES5, no build step.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var RangeControl = wp.components.RangeControl;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var SelectControl = wp.components.SelectControl;
	var ServerSideRender = wp.serverSideRender;

	function preview( name, attributes ) {
		return el( ServerSideRender, { block: name, attributes: attributes } );
	}

	wp.blocks.registerBlockType( 'placebridge/listing', {
		edit: function ( props ) {
			var a = props.attributes;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Listing', 'placebridge' ) },
						el( TextControl, {
							label: __( 'Listing ID', 'placebridge' ),
							help: __( 'Leave at 0 to use the current listing.', 'placebridge' ),
							type: 'number',
							value: a.listingId,
							onChange: function ( v ) {
								props.setAttributes( { listingId: parseInt( v, 10 ) || 0 } );
							},
						} )
					)
				),
				preview( 'placebridge/listing', a )
			);
		},
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'placebridge/directory', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( v ) {
					var o = {};
					o[ key ] = v;
					props.setAttributes( o );
				};
			};
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Directory', 'placebridge' ) },
						el( RangeControl, { label: __( 'Listings per page', 'placebridge' ), min: 1, max: 48, value: a.perPage, onChange: set( 'perPage' ) } ),
						el( RangeControl, { label: __( 'Columns', 'placebridge' ), min: 1, max: 4, value: a.columns, onChange: set( 'columns' ) } ),
						el( TextControl, { label: __( 'Only this location (slug)', 'placebridge' ), value: a.location, onChange: set( 'location' ) } ),
						el( TextControl, { label: __( 'Only this category (slug)', 'placebridge' ), value: a.category, onChange: set( 'category' ) } ),
						el( SelectControl, {
							label: __( 'Order by', 'placebridge' ),
							value: a.orderby,
							options: [
								{ label: __( 'Name', 'placebridge' ), value: 'title' },
								{ label: __( 'Newest', 'placebridge' ), value: 'date' },
								{ label: __( 'Manual order', 'placebridge' ), value: 'menu_order' },
								{ label: __( 'Random', 'placebridge' ), value: 'rand' },
							],
							onChange: set( 'orderby' ),
						} ),
						el( ToggleControl, { label: __( 'Show search and filters', 'placebridge' ), checked: a.filters, onChange: set( 'filters' ) } )
					)
				),
				preview( 'placebridge/directory', a )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
