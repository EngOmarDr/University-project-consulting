import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:project1/Network/remote/dio_helper.dart';
import 'package:project1/models/user_booked_appointments.dart';
import 'package:flutter_gen/gen_l10n/app_localizations.dart';
import 'package:project1/modules/User%20Booked%20Appointment/cubit/states.dart';

class UserBookedCubit extends Cubit<UserBookedAppointmentStates> {
  UserBookedCubit() : super(UserBookedAppointmentIntit());

  List<Appointment> appoiantment = [];

  late List<String> daysMenuItems;

  void setDate(context) {
    daysMenuItems = [
      AppLocalizations.of(context)!.saturday,
      AppLocalizations.of(context)!.sunday,
      AppLocalizations.of(context)!.monday,
      AppLocalizations.of(context)!.tuesday,
      AppLocalizations.of(context)!.wednesday,
      AppLocalizations.of(context)!.thursday,
      AppLocalizations.of(context)!.friday,
    ];
  }

  Future<void> getAppointments() async {
    emit(LoadingState());
    appoiantment = await DioHelper.userAppointments();
    emit(FinishLoadingState());
  }
}
