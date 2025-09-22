

window.ds = {
    presence: (string) ->
        if ds.present(string) then string else null


    present: (string) ->
        string? && string != ''
}