Set WshShell = CreateObject("WScript.Shell")
If WScript.Arguments.Count > 0 Then
    WshShell.Run Chr(34) & WScript.Arguments(0) & Chr(34), 0, False
End If
Set WshShell = Nothing
