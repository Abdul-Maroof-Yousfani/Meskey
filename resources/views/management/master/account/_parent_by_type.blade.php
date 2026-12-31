{{-- Parent Account list shows only the accounts of the selected Account Type.
     Options carry data-type; data-saved on the select keeps the parent already saved on the account --}}
<script>
    $(document).ready(function() {
        const $form = $('.account-form').last();
        const $type = $form.find('[name="account_type"]');
        const $parent = $form.find('[name="parent_id"]');
        const $empty = $parent.find('option[value=""]');
        const $all = $parent.find('option:not([value=""])').detach();

        // select2 cannot hide options, so they are taken out and put back
        function fill(selectedId, keepSaved) {
            const type = $type.val();
            $all.detach().prop('selected', false);
            const $match = $all.filter(function() {
                return (type && this.dataset.type === type) || (keepSaved && this.value === selectedId);
            });
            $empty.text(type ? 'Select Parent Account' : 'Select Account Type first');
            $parent.append($match);
            $parent.val($match.is((i, el) => el.value === selectedId) ? selectedId : '').trigger('change');
        }

        $type.on('change', () => fill($parent.val(), false));
        fill(String($parent.data('saved') || ''), true);
    });
</script>
