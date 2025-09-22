// data-e-steam-user-id

$(document).on('turbolinks:load', () => {
    const userElements=$('[data-e-steam-user-id]');

    userElements.each(function() {
        const userId=$(this).data('e-steam-user-id');

        const newLink=$('<a>',{
            href: `/db/ensemble/user/${userId}`,
            text: $(this).text()
        });

        $(this).replaceWith(newLink);
    });
});