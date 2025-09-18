# -*- coding: utf-8 -*-
from .server import Server
from .sekai import API
from .models import Models


class SekaiP(API, Models):
    def __init__(
        self,
        uuid: str = None,
        accessToken: str = None,
        noLogin: bool = False,
        authData=None,
    ):
        self.server = Server(self)

        self.uuid = uuid
        self.SessionId = None
        self.accessToken = None
        self.isLogin = False

        API.__init__(self)

        if not noLogin:
            self.userLogin(accessToken, authData=authData)
            self.__initAll()

    def __initAll(self):
        self.userData = self.getUserData()
