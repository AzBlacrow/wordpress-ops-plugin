(function (blocks, element, blockEditor, components) {
  var el = element.createElement;
  blocks.registerBlockType('ops/report', {
    edit: function (props) {
      return el(
        'div',
        blockEditor.useBlockProps(),
        el('strong', null, 'Ops Report'),
        el('p', null, 'Sales summary and low-stock alerts render here on the front end.'),
        el(components.ToggleControl, {
          label: 'Show low-stock table',
          checked: props.attributes.showLowStock,
          onChange: function (value) { props.setAttributes({ showLowStock: value }); },
        })
      );
    },
    // Dynamic block: PHP render_callback produces the markup.
    save: function () { return null; },
  });
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components);
