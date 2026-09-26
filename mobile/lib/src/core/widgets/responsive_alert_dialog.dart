import 'package:flutter/material.dart';

const insetDialogResponsif = EdgeInsets.symmetric(horizontal: 16, vertical: 24);

double lebarDialogResponsif(BuildContext context) {
  return (MediaQuery.sizeOf(context).width - insetDialogResponsif.horizontal)
      .clamp(0.0, 560.0)
      .toDouble();
}

class ResponsiveAlertDialog extends StatelessWidget {
  const ResponsiveAlertDialog({
    this.title,
    this.content,
    this.actions,
    this.titlePadding,
    this.contentPadding,
    this.actionsPadding,
    this.scrollable = false,
    super.key,
  });

  final Widget? title;
  final Widget? content;
  final List<Widget>? actions;
  final EdgeInsetsGeometry? titlePadding;
  final EdgeInsetsGeometry? contentPadding;
  final EdgeInsetsGeometry? actionsPadding;
  final bool scrollable;

  @override
  Widget build(BuildContext context) {
    final width = lebarDialogResponsif(context);
    final dialogActions = actions;
    final alignedActions = dialogActions == null || dialogActions.length != 2
        ? dialogActions
        : <Widget>[
            IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Expanded(child: dialogActions[0]),
                  const SizedBox(width: 8),
                  Expanded(child: dialogActions[1]),
                ],
              ),
            ),
          ];

    return AlertDialog(
      constraints: BoxConstraints.tightFor(width: width),
      insetPadding: insetDialogResponsif,
      title: title,
      content: content,
      actions: alignedActions,
      titlePadding: titlePadding,
      contentPadding: contentPadding,
      actionsPadding: actionsPadding,
      scrollable: scrollable,
    );
  }
}
